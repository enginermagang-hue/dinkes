<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Master\Concerns\MengelolaMaster;
use App\Http\Requests\Master\ObatRequest;
use App\Models\AuditLog;
use App\Models\KategoriObat;
use App\Models\Obat;
use App\Models\Satuan;
use App\Models\Stok;
use App\Support\Audit\AuditTrail;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ObatController extends Controller
{
    use MengelolaMaster;

    public function index(Request $request): View|JsonResponse
    {
        $cari = $request->string('cari')->toString();
        $saring = [
            'golongan' => $request->string('golongan')->toString(),
            'kategori_obat_id' => $request->string('kategori_obat_id')->toString(),
            'satuan_id' => $request->string('satuan_id')->toString(),
            'status' => $request->string('status')->toString(),
        ];

        $query = $this->terapkanPencarian(
            Obat::query()->with(['kategoriObat', 'satuan'])->withCount('harga')->withMax('harga', 'harga'),
            $cari,
            ['kode', 'nama_generik', 'nama_merek']
        );

        if ($saring['golongan'] !== '') {
            $query->where('golongan', $saring['golongan']);
        }

        if ($saring['kategori_obat_id'] !== '') {
            $query->where('kategori_obat_id', $saring['kategori_obat_id']);
        }

        if ($saring['satuan_id'] !== '') {
            $query->where('satuan_id', $saring['satuan_id']);
        }

        if ($saring['status'] === 'aktif') {
            $query->where('aktif', true);
        } elseif ($saring['status'] === 'nonaktif') {
            $query->where('aktif', false);
        }

        $daftar = $query
            ->orderBy('kode')
            ->paginate($this->perHalaman())
            ->withQueryString();

        if (($balasan = $this->balasIndex($request, 'master.obat._baris', $daftar)) !== null) {
            return $balasan;
        }

        return view('master.obat.index', [
            'judul' => 'Obat dan BMHP',
            'deskripsi' => 'Master item obat dan BMHP beserta NIE, sediaan, dan satuannya.',
            'daftar' => $daftar,
            'cari' => $cari,
            'saring' => $saring,
            'kategori' => KategoriObat::query()->aktif()->orderBy('nama')->get(['id', 'nama']),
            'satuan' => Satuan::query()->aktif()->orderBy('nama')->get(['id', 'nama']),
            'golongan' => Obat::GOLONGAN,
        ]);
    }

    public function store(ObatRequest $request): JsonResponse|RedirectResponse
    {
        $obat = Obat::query()->create($request->validated() + ['aktif' => true]);
        AuditTrail::catat(AuditLog::AKSI_CREATE, $obat);

        return $this->berhasil('Obat ditambahkan.');
    }

    public function update(ObatRequest $request, Obat $obat): JsonResponse|RedirectResponse
    {
        $lama = $obat->getOriginal();
        $obat->update($request->validated());
        AuditTrail::catat(AuditLog::AKSI_UPDATE, $obat, $lama);

        return $this->berhasil('Obat diperbarui.');
    }

    public function toggle(Obat $obat): JsonResponse|RedirectResponse
    {
        $lama = $obat->getOriginal();

        $balasan = $this->balikAktif(
            $obat,
            Stok::query()->where('obat_id', $obat->id)->exists()
                || $obat->formulariumItem()->exists(),
            'Obat masih dipakai stok atau formularium sehingga tidak dapat dinonaktifkan.'
        );

        if ($obat->wasChanged()) {
            AuditTrail::catat(AuditLog::AKSI_UPDATE, $obat, $lama);
        }

        return $balasan;
    }
}
