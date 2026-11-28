<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\MutasiStokRequest;
use App\Models\Batch;
use App\Models\LokasiPenyimpanan;
use App\Models\MutasiStok;
use App\Models\Stok;
use App\Services\Stok\MutasiContext;
use App\Services\Stok\StokService;
use App\Support\Auth\FasilitasAccess;
use App\Support\Database\DatabaseCompat;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StokController extends Controller
{
    public function __construct(protected StokService $stokService) {}

    /**
     * Daftar stok pada lokasi yang boleh diakses pengguna.
     */
    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'lokasi_penyimpanan_id' => ['nullable', 'integer', 'exists:lokasi_penyimpanan,id'],
            'menipis' => ['nullable', 'boolean'],
            'cari' => ['nullable', 'string', 'max:100'],
        ]);

        $query = Stok::query()
            ->with(['obat:id,kode,nama_generik,satuan_id', 'obat.satuan:id,nama', 'lokasiPenyimpanan:id,nama,fasilitas_id'])
            ->whereHas('lokasiPenyimpanan', function ($lokasi) use ($request): void {
                FasilitasAccess::batasi($lokasi, $request->user(), 'fasilitas_id');
            });

        if (isset($data['lokasi_penyimpanan_id'])) {
            $query->where('lokasi_penyimpanan_id', $data['lokasi_penyimpanan_id']);
        }

        if ($request->boolean('menipis')) {
            $query->menipis();
        }

        if (filled($data['cari'] ?? null)) {
            $query->whereHas('obat', function ($obat) use ($data): void {
                DatabaseCompat::likeSearch($obat, ['kode', 'nama_generik', 'nama_merek'], $data['cari']);
            });
        }

        return response()->json([
            'data' => $query->orderBy('id')->get(),
            'message' => 'Berhasil',
        ]);
    }

    /**
     * Kartu stok: riwayat mutasi satu item pada satu lokasi.
     */
    public function riwayat(Request $request, Stok $stok): JsonResponse
    {
        $lokasi = $stok->lokasiPenyimpanan;

        abort_unless(
            FasilitasAccess::bolehAkses($request->user(), $lokasi?->fasilitas_id),
            403,
            'Anda tidak berhak atas data fasilitas ini.'
        );

        $mutasi = MutasiStok::query()
            ->untukKartuStok($stok->lokasi_penyimpanan_id, $stok->obat_id)
            ->with('batch:id,nomor_batch,tanggal_expired')
            ->limit(500)
            ->get();

        return response()->json([
            'data' => [
                'stok' => $stok,
                'mutasi' => $mutasi,
            ],
            'message' => 'Berhasil',
        ]);
    }

    /**
     * Mutasi stok manual (masuk, keluar, atau penyesuaian).
     */
    public function mutasi(MutasiStokRequest $request): JsonResponse
    {
        $data = $request->validated();

        $lokasi = LokasiPenyimpanan::query()->findOrFail($data['lokasi_penyimpanan_id']);

        abort_unless(
            FasilitasAccess::bolehAkses($request->user(), $lokasi->fasilitas_id),
            403,
            'Anda tidak berhak atas data fasilitas ini.'
        );

        $stok = $this->stokService->pastikanStok($lokasi->id, $data['obat_id']);
        $batch = isset($data['batch_id']) ? Batch::query()->findOrFail($data['batch_id']) : null;

        $konteks = new MutasiContext(
            sumber: 'manual',
            keterangan: $data['keterangan'] ?? null,
            dicatatOleh: $request->user()->id,
        );

        $hasil = match ($data['jenis']) {
            'masuk' => [$this->stokService->masuk($stok, $data['jumlah'], $konteks, $batch)],
            'keluar' => $this->stokService->keluar($stok, $data['jumlah'], $konteks, $batch),
            'penyesuaian' => array_filter([
                $this->stokService->penyesuaian($stok, $data['saldo_baru'], $konteks, $batch),
            ]),
        };

        return response()->json([
            'data' => [
                'stok' => $stok->fresh(),
                'mutasi' => array_values($hasil),
            ],
            'message' => 'Mutasi stok tercatat',
        ], 201);
    }
}
