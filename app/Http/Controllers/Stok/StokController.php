<?php

namespace App\Http\Controllers\Stok;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Master\Concerns\MengelolaMaster;
use App\Models\Batch;
use App\Models\LokasiPenyimpanan;
use App\Models\MutasiStok;
use App\Models\Stok;
use App\Support\Auth\FasilitasAccess;
use App\Support\Database\DatabaseCompat;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Halaman persediaan: saldo stok, kartu stok, dan batch mendekati
 * kedaluwarsa. Mutasi manual tetap memakai endpoint internal
 * /api/stok/mutasi agar seluruh aturan stok berada di satu layanan.
 */
class StokController extends Controller
{
    use MengelolaMaster;

    public function index(Request $request): View|JsonResponse
    {
        $pengguna = $request->user();
        $cari = trim($request->string('cari')->toString());
        $status = $request->string('status')->toString();
        $status = array_key_exists($status, Stok::STATUS) ? $status : '';
        $lokasiId = $request->integer('lokasi_penyimpanan_id') ?: null;

        $daftarLokasi = LokasiPenyimpanan::query()
            ->with('fasilitas:id,nama')
            ->whereHas('fasilitas', function ($fasilitas) use ($pengguna): void {
                FasilitasAccess::batasi($fasilitas, $pengguna, 'id');
            })
            ->orderBy('nama')
            ->get(['id', 'nama', 'jenis', 'fasilitas_id']);

        if ($lokasiId !== null && ! $daftarLokasi->contains(fn (LokasiPenyimpanan $lokasi): bool => $lokasi->id === $lokasiId)) {
            abort(403, 'Anda tidak berhak atas lokasi penyimpanan ini.');
        }

        $query = Stok::query()
            ->with([
                'obat:id,kode,nama_generik,nama_merek,satuan_id',
                'obat.satuan:id,nama',
                'lokasiPenyimpanan:id,nama,fasilitas_id',
                'lokasiPenyimpanan.fasilitas:id,nama',
                'batch' => function ($batch): void {
                    $batch->tersedia()->fefo()->limit(1);
                },
            ])
            ->whereHas('lokasiPenyimpanan', function ($lokasi) use ($pengguna): void {
                FasilitasAccess::batasi($lokasi, $pengguna, 'fasilitas_id');
            });

        if ($lokasiId !== null) {
            $query->where('lokasi_penyimpanan_id', $lokasiId);
        }

        if ($cari !== '') {
            $query->whereHas('obat', function ($obat) use ($cari): void {
                DatabaseCompat::likeSearch($obat, ['kode', 'nama_generik', 'nama_merek'], $cari);
            });
        }

        if ($status !== '') {
            $query->berstatus($status);
        }

        $daftar = $query
            ->orderBy('jumlah')
            ->orderBy('id')
            ->paginate($this->perHalaman())
            ->withQueryString();

        if (($balasan = $this->balasIndex($request, 'stok._baris', $daftar)) !== null) {
            return $balasan;
        }

        $stokId = $request->integer('stok_id') ?: null;
        $terpilih = null;

        if ($stokId !== null) {
            $terpilih = Stok::query()
                ->with([
                    'obat:id,kode,nama_generik,nama_merek,satuan_id',
                    'obat.satuan:id,nama',
                    'lokasiPenyimpanan:id,nama,fasilitas_id',
                ])
                ->find($stokId);

            abort_if($terpilih === null, 404);

            abort_unless(
                FasilitasAccess::bolehAkses($pengguna, $terpilih->lokasiPenyimpanan?->fasilitas_id),
                403,
                'Anda tidak berhak atas kartu stok ini.'
            );
        }

        $terpilih ??= $daftar->first();

        $mutasi = $terpilih === null
            ? collect()
            : MutasiStok::query()
                ->untukKartuStok($terpilih->lokasi_penyimpanan_id, $terpilih->obat_id)
                ->with('batch:id,nomor_batch,tanggal_expired')
                ->limit(200)
                ->get();

        $batchKedaluwarsa = Batch::query()
            ->with([
                'stok.obat:id,kode,nama_generik,satuan_id',
                'stok.obat.satuan:id,nama',
                'stok.lokasiPenyimpanan:id,nama,fasilitas_id',
            ])
            ->tersedia()
            ->kedaluwarsaDalam(180)
            ->whereHas('stok.lokasiPenyimpanan', function ($lokasi) use ($pengguna, $lokasiId): void {
                FasilitasAccess::batasi($lokasi, $pengguna, 'fasilitas_id');

                if ($lokasiId !== null) {
                    $lokasi->where('id', $lokasiId);
                }
            })
            ->orderBy('tanggal_expired')
            ->limit(10)
            ->get();

        return view('stok.index', [
            'judul' => 'Stok dan Mutasi',
            'deskripsi' => 'Saldo per lokasi, kartu stok, dan batch mendekati kedaluwarsa.',
            'daftar' => $daftar,
            'cari' => $cari,
            'status' => $status,
            'lokasiId' => $lokasiId,
            'daftarLokasi' => $daftarLokasi,
            'opsiLokasi' => $daftarLokasi
                ->mapWithKeys(fn (LokasiPenyimpanan $lokasi): array => [
                    $lokasi->id => $lokasi->nama.' · '.($lokasi->fasilitas?->nama ?? 'Fasilitas'),
                ])
                ->all(),
            'statusPilihan' => Stok::STATUS,
            'terpilih' => $terpilih,
            'mutasi' => $mutasi,
            'batchKedaluwarsa' => $batchKedaluwarsa,
        ]);
    }

    /**
     * Potongan HTML kartu stok untuk pembaruan tanpa muat ulang halaman.
     */
    public function kartu(Request $request, Stok $stok): JsonResponse|RedirectResponse
    {
        $stok->loadMissing([
            'obat:id,kode,nama_generik,nama_merek,satuan_id',
            'obat.satuan:id,nama',
            'lokasiPenyimpanan:id,nama,fasilitas_id',
        ]);

        abort_unless(
            FasilitasAccess::bolehAkses($request->user(), $stok->lokasiPenyimpanan?->fasilitas_id),
            403,
            'Anda tidak berhak atas kartu stok ini.'
        );

        if (! $request->wantsJson()) {
            return redirect()->route('stok.index', ['stok_id' => $stok->id]);
        }

        $mutasi = MutasiStok::query()
            ->untukKartuStok($stok->lokasi_penyimpanan_id, $stok->obat_id)
            ->with('batch:id,nomor_batch,tanggal_expired')
            ->limit(200)
            ->get();

        return response()->json([
            'html' => view('stok._kartu', ['terpilih' => $stok, 'mutasi' => $mutasi])->render(),
            'judul' => $stok->obat?->nama_generik,
        ]);
    }
}
