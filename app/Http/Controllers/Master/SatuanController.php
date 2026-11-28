<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Master\Concerns\MengelolaMaster;
use App\Http\Requests\Master\SatuanRequest;
use App\Models\AuditLog;
use App\Models\Satuan;
use App\Support\Audit\AuditTrail;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SatuanController extends Controller
{
    use MengelolaMaster;

    public function index(Request $request): View|JsonResponse
    {
        $cari = $request->string('cari')->toString();

        $daftar = $this->terapkanPencarian(
            Satuan::query()->withCount('obat'),
            $cari,
            ['kode', 'nama']
        )
            ->orderBy('kode')
            ->paginate($this->perHalaman())
            ->withQueryString();

        if (($balasan = $this->balasIndex($request, 'master.satuan._baris', $daftar)) !== null) {
            return $balasan;
        }

        return view('master.satuan.index', [
            'judul' => 'Satuan',
            'deskripsi' => 'Satuan terkecil obat dan BMHP.',
            'daftar' => $daftar,
            'cari' => $cari,
        ]);
    }

    public function store(SatuanRequest $request): JsonResponse|RedirectResponse
    {
        $satuan = Satuan::query()->create($request->validated() + ['aktif' => true]);
        AuditTrail::catat(AuditLog::AKSI_CREATE, $satuan);

        return $this->berhasil('Satuan ditambahkan.');
    }

    public function update(SatuanRequest $request, Satuan $satuan): JsonResponse|RedirectResponse
    {
        $lama = $satuan->getOriginal();
        $satuan->update($request->validated());
        AuditTrail::catat(AuditLog::AKSI_UPDATE, $satuan, $lama);

        return $this->berhasil('Satuan diperbarui.');
    }

    public function toggle(Satuan $satuan): JsonResponse|RedirectResponse
    {
        $lama = $satuan->getOriginal();

        $balasan = $this->balikAktif(
            $satuan,
            $satuan->obat()->exists() || $satuan->obatHarga()->exists(),
            'Satuan masih dipakai obat atau harga sehingga tidak dapat dinonaktifkan.'
        );

        if ($satuan->wasChanged()) {
            AuditTrail::catat(AuditLog::AKSI_UPDATE, $satuan, $lama);
        }

        return $balasan;
    }
}
