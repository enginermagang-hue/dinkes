<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Master\Concerns\MengelolaMaster;
use App\Http\Requests\Master\LokasiPenyimpananRequest;
use App\Models\AuditLog;
use App\Models\Fasilitas;
use App\Models\LokasiPenyimpanan;
use App\Models\Stok;
use App\Support\Audit\AuditTrail;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LokasiPenyimpananController extends Controller
{
    use MengelolaMaster;

    public function index(Request $request): View|JsonResponse
    {
        $cari = $request->string('cari')->toString();

        $daftar = $this->terapkanPencarian(
            LokasiPenyimpanan::query()->with('fasilitas'),
            $cari,
            ['nama', 'zona']
        )
            ->orderBy('nama')
            ->paginate($this->perHalaman())
            ->withQueryString();

        if (($balasan = $this->balasIndex($request, 'master.lokasi._baris', $daftar)) !== null) {
            return $balasan;
        }

        return view('master.lokasi.index', [
            'judul' => 'Lokasi Penyimpanan',
            'deskripsi' => 'Gudang, ruang obat, dan instalasi farmasi beserta zona dan suhunya.',
            'daftar' => $daftar,
            'cari' => $cari,
            'jenis' => LokasiPenyimpanan::JENIS,
            'fasilitas' => Fasilitas::query()
                ->where('status', Fasilitas::STATUS_AKTIF)
                ->orderBy('nama')
                ->get(['id', 'nama']),
        ]);
    }

    public function store(LokasiPenyimpananRequest $request): JsonResponse|RedirectResponse
    {
        $lokasi = LokasiPenyimpanan::query()->create($request->validated() + ['aktif' => true]);
        AuditTrail::catat(AuditLog::AKSI_CREATE, $lokasi);

        return $this->berhasil('Lokasi penyimpanan ditambahkan.');
    }

    public function update(LokasiPenyimpananRequest $request, LokasiPenyimpanan $lokasiPenyimpanan): JsonResponse|RedirectResponse
    {
        $lama = $lokasiPenyimpanan->getOriginal();
        $lokasiPenyimpanan->update($request->validated());
        AuditTrail::catat(AuditLog::AKSI_UPDATE, $lokasiPenyimpanan, $lama);

        return $this->berhasil('Lokasi penyimpanan diperbarui.');
    }

    public function toggle(LokasiPenyimpanan $lokasiPenyimpanan): JsonResponse|RedirectResponse
    {
        $lama = $lokasiPenyimpanan->getOriginal();

        $balasan = $this->balikAktif(
            $lokasiPenyimpanan,
            Stok::query()->where('lokasi_penyimpanan_id', $lokasiPenyimpanan->id)->exists(),
            'Lokasi masih memiliki stok aktif sehingga tidak dapat dinonaktifkan.'
        );

        if ($lokasiPenyimpanan->wasChanged()) {
            AuditTrail::catat(AuditLog::AKSI_UPDATE, $lokasiPenyimpanan, $lama);
        }

        return $balasan;
    }
}
