<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Master\Concerns\MengelolaMaster;
use App\Http\Requests\Master\KategoriObatRequest;
use App\Models\AuditLog;
use App\Models\KategoriObat;
use App\Support\Audit\AuditTrail;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KategoriObatController extends Controller
{
    use MengelolaMaster;

    public function index(Request $request): View|JsonResponse
    {
        $cari = $request->string('cari')->toString();

        $daftar = $this->terapkanPencarian(
            KategoriObat::query()->withCount('obat'),
            $cari,
            ['kode', 'nama']
        )
            ->orderBy('kode')
            ->paginate($this->perHalaman())
            ->withQueryString();

        if (($balasan = $this->balasIndex($request, 'master.kategori-obat._baris', $daftar)) !== null) {
            return $balasan;
        }

        return view('master.kategori-obat.index', [
            'judul' => 'Kategori Obat',
            'deskripsi' => 'Pengelompokan obat untuk filter dan laporan.',
            'daftar' => $daftar,
            'cari' => $cari,
        ]);
    }

    public function store(KategoriObatRequest $request): JsonResponse|RedirectResponse
    {
        $kategori = KategoriObat::query()->create($request->validated() + ['aktif' => true]);
        AuditTrail::catat(AuditLog::AKSI_CREATE, $kategori);

        return $this->berhasil('Kategori ditambahkan.');
    }

    public function update(KategoriObatRequest $request, KategoriObat $kategoriObat): JsonResponse|RedirectResponse
    {
        $lama = $kategoriObat->getOriginal();
        $kategoriObat->update($request->validated());
        AuditTrail::catat(AuditLog::AKSI_UPDATE, $kategoriObat, $lama);

        return $this->berhasil('Kategori diperbarui.');
    }

    public function toggle(KategoriObat $kategoriObat): JsonResponse|RedirectResponse
    {
        $lama = $kategoriObat->getOriginal();

        $balasan = $this->balikAktif(
            $kategoriObat,
            $kategoriObat->obat()->exists(),
            'Kategori masih dipakai obat sehingga tidak dapat dinonaktifkan.'
        );

        if ($kategoriObat->wasChanged()) {
            AuditTrail::catat(AuditLog::AKSI_UPDATE, $kategoriObat, $lama);
        }

        return $balasan;
    }
}
