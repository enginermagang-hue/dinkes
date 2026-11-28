<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Master\Concerns\MengelolaMaster;
use App\Http\Requests\Master\SupplierRequest;
use App\Models\AuditLog;
use App\Models\Supplier;
use App\Support\Audit\AuditTrail;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SupplierController extends Controller
{
    use MengelolaMaster;

    public function index(Request $request): View|JsonResponse
    {
        $cari = $request->string('cari')->toString();

        $daftar = $this->terapkanPencarian(
            Supplier::query()->withCount('obatHarga'),
            $cari,
            ['kode', 'nama', 'email', 'kontak_person']
        )
            ->orderBy('kode')
            ->paginate($this->perHalaman())
            ->withQueryString();

        if (($balasan = $this->balasIndex($request, 'master.supplier._baris', $daftar)) !== null) {
            return $balasan;
        }

        return view('master.supplier.index', [
            'judul' => 'Supplier',
            'deskripsi' => 'Penyedia obat dan BMHP beserta lead time pengadaan.',
            'daftar' => $daftar,
            'cari' => $cari,
        ]);
    }

    public function store(SupplierRequest $request): JsonResponse|RedirectResponse
    {
        $supplier = Supplier::query()->create($request->validated() + ['aktif' => true]);
        AuditTrail::catat(AuditLog::AKSI_CREATE, $supplier);

        return $this->berhasil('Supplier ditambahkan.');
    }

    public function update(SupplierRequest $request, Supplier $supplier): JsonResponse|RedirectResponse
    {
        $lama = $supplier->getOriginal();
        $supplier->update($request->validated());
        AuditTrail::catat(AuditLog::AKSI_UPDATE, $supplier, $lama);

        return $this->berhasil('Supplier diperbarui.');
    }

    public function toggle(Supplier $supplier): JsonResponse|RedirectResponse
    {
        $lama = $supplier->getOriginal();

        $balasan = $this->balikAktif(
            $supplier,
            $supplier->obatHarga()->exists(),
            'Supplier masih dipakai data harga sehingga tidak dapat dinonaktifkan.'
        );

        if ($supplier->wasChanged()) {
            AuditTrail::catat(AuditLog::AKSI_UPDATE, $supplier, $lama);
        }

        return $balasan;
    }
}
