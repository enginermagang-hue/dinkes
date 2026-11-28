<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Master\Concerns\MengelolaMaster;
use App\Http\Requests\Master\DiagnosaRequest;
use App\Models\AuditLog;
use App\Models\Diagnosa;
use App\Models\Penggunaan;
use App\Support\Audit\AuditTrail;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DiagnosaController extends Controller
{
    use MengelolaMaster;

    public function index(Request $request): View|JsonResponse
    {
        $cari = $request->string('cari')->toString();

        $daftar = $this->terapkanPencarian(
            Diagnosa::query(),
            $cari,
            ['kode', 'nama', 'kategori']
        )
            ->orderBy('kode')
            ->paginate($this->perHalaman())
            ->withQueryString();

        if (($balasan = $this->balasIndex($request, 'master.diagnosa._baris', $daftar)) !== null) {
            return $balasan;
        }

        return view('master.diagnosa.index', [
            'judul' => 'Diagnosa',
            'deskripsi' => 'Kode ICD-10 yang dipakai fasilitas.',
            'daftar' => $daftar,
            'cari' => $cari,
        ]);
    }

    public function store(DiagnosaRequest $request): JsonResponse|RedirectResponse
    {
        $diagnosa = Diagnosa::query()->create($request->validated() + ['aktif' => true]);
        AuditTrail::catat(AuditLog::AKSI_CREATE, $diagnosa);

        return $this->berhasil('Diagnosa ditambahkan.');
    }

    public function update(DiagnosaRequest $request, Diagnosa $diagnosa): JsonResponse|RedirectResponse
    {
        $lama = $diagnosa->getOriginal();
        $diagnosa->update($request->validated());
        AuditTrail::catat(AuditLog::AKSI_UPDATE, $diagnosa, $lama);

        return $this->berhasil('Diagnosa diperbarui.');
    }

    public function toggle(Diagnosa $diagnosa): JsonResponse|RedirectResponse
    {
        $lama = $diagnosa->getOriginal();

        $balasan = $this->balikAktif(
            $diagnosa,
            Penggunaan::query()->where('diagnosa_id', $diagnosa->id)->exists(),
            'Diagnosa masih dipakai catatan pelayanan sehingga tidak dapat dinonaktifkan.'
        );

        if ($diagnosa->wasChanged()) {
            AuditTrail::catat(AuditLog::AKSI_UPDATE, $diagnosa, $lama);
        }

        return $balasan;
    }
}
