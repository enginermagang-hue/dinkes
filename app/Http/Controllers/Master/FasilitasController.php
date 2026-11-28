<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Master\Concerns\MengelolaMaster;
use App\Http\Requests\Master\FasilitasRequest;
use App\Models\AuditLog;
use App\Models\Fasilitas;
use App\Support\Audit\AuditTrail;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FasilitasController extends Controller
{
    use MengelolaMaster;

    public function index(Request $request): View|JsonResponse
    {
        $cari = $request->string('cari')->toString();

        $daftar = $this->terapkanPencarian(
            Fasilitas::query()->with('parent'),
            $cari,
            ['kode', 'nama']
        )
            ->orderBy('jenis')
            ->orderBy('kode')
            ->paginate($this->perHalaman())
            ->withQueryString();

        if (($balasan = $this->balasIndex($request, 'master.fasilitas._baris', $daftar)) !== null) {
            return $balasan;
        }

        return view('master.fasilitas.index', [
            'judul' => 'Fasilitas',
            'deskripsi' => 'Dinas, RSUD, Puskesmas, dan Pustu beserta hierarkinya.',
            'daftar' => $daftar,
            'cari' => $cari,
            'jenis' => Fasilitas::JENIS,
            'induk' => Fasilitas::query()
                ->where('jenis', Fasilitas::JENIS_PUSKESMAS)
                ->where('status', Fasilitas::STATUS_AKTIF)
                ->orderBy('nama')
                ->get(['id', 'nama']),
        ]);
    }

    public function store(FasilitasRequest $request): JsonResponse|RedirectResponse
    {
        $fasilitas = Fasilitas::query()->create($request->validated() + ['status' => Fasilitas::STATUS_AKTIF]);
        AuditTrail::catat(AuditLog::AKSI_CREATE, $fasilitas);

        return $this->berhasil('Fasilitas ditambahkan.');
    }

    public function update(FasilitasRequest $request, Fasilitas $fasilitas): JsonResponse|RedirectResponse
    {
        $lama = $fasilitas->getOriginal();
        $fasilitas->update($request->validated());
        AuditTrail::catat(AuditLog::AKSI_UPDATE, $fasilitas, $lama);

        return $this->berhasil('Fasilitas diperbarui.');
    }

    public function toggle(Fasilitas $fasilitas): JsonResponse|RedirectResponse
    {
        $akanNonaktif = $fasilitas->status === Fasilitas::STATUS_AKTIF;

        if ($akanNonaktif && ($fasilitas->children()->exists()
            || $fasilitas->lokasiPenyimpanan()->exists()
            || $fasilitas->penggunaFasilitas()->exists())) {
            return $this->galat('Fasilitas masih memiliki data terkait sehingga tidak dapat dinonaktifkan.');
        }

        $lama = $fasilitas->getOriginal();
        $fasilitas->forceFill([
            'status' => $akanNonaktif ? Fasilitas::STATUS_NONAKTIF : Fasilitas::STATUS_AKTIF,
        ])->save();
        AuditTrail::catat(AuditLog::AKSI_UPDATE, $fasilitas, $lama);

        return $this->berhasil(
            $fasilitas->status === Fasilitas::STATUS_AKTIF ? 'Data diaktifkan kembali.' : 'Data dinonaktifkan.'
        );
    }
}
