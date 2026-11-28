<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pengiriman;
use App\Services\Stok\PengirimanService;
use App\Support\Auth\FasilitasAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class PengirimanController extends Controller
{
    public function __construct(protected PengirimanService $pengirimanService) {}

    public function index(Request $request): JsonResponse
    {
        $query = Pengiriman::query()
            ->with('items')
            ->where(function ($q) use ($request): void {
                FasilitasAccess::batasi($q, $request->user(), 'fasilitas_tujuan_id');
            });

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        return response()->json(['data' => $query->latest('id')->get(), 'message' => 'Berhasil']);
    }

    /**
     * Kirim barang: stok asal berkurang dan status menjadi "dikirim".
     */
    public function kirim(Request $request, Pengiriman $pengiriman): JsonResponse
    {
        abort_unless($request->user()->can('distribusi.kelola'), 403, 'Tidak berhak mengirim barang.');

        abort_unless(
            FasilitasAccess::bolehAkses($request->user(), $pengiriman->fasilitas_tujuan_id),
            403,
            'Anda tidak berhak atas data fasilitas ini.'
        );

        if (! in_array($pengiriman->status, [Pengiriman::STATUS_DISIAPKAN], true)) {
            throw ValidationException::withMessages([
                'status' => 'Pengiriman tidak berada pada status disiapkan.',
            ]);
        }

        $data = $request->validate([
            'baris' => ['required', 'array', 'min:1'],
            'baris.*.obat_id' => ['required', 'integer', 'exists:obat,id'],
            'baris.*.jumlah' => ['required', 'integer', 'min:1'],
            'baris.*.batch_id' => ['nullable', 'integer', 'exists:batch,id'],
        ]);

        $hasil = $this->pengirimanService->kirim($pengiriman, $data['baris']);

        return response()->json([
            'data' => $hasil->load('items'),
            'message' => 'Pengiriman dicatat',
        ], 201);
    }

    /**
     * Terima barang di fasilitas tujuan.
     */
    public function terima(Request $request, Pengiriman $pengiriman): JsonResponse
    {
        abort_unless($request->user()->can('distribusi.kelola'), 403, 'Tidak berhak menerima barang.');

        abort_unless(
            FasilitasAccess::bolehAkses($request->user(), $pengiriman->fasilitas_tujuan_id),
            403,
            'Anda tidak berhak atas data fasilitas ini.'
        );

        if ($pengiriman->status !== Pengiriman::STATUS_DIKIRIM) {
            throw ValidationException::withMessages([
                'status' => 'Pengiriman belum dikirim atau sudah diterima.',
            ]);
        }

        $data = $request->validate([
            'baris' => ['required', 'array', 'min:1'],
            'baris.*.item_id' => ['required', 'integer', 'exists:pengiriman_item,id'],
            'baris.*.jumlah_diterima' => ['required', 'integer', 'min:0'],
        ]);

        $pengiriman->forceFill(['diterima_oleh' => $request->user()->id])->save();

        $hasil = $this->pengirimanService->terima($pengiriman, $data['baris']);

        return response()->json([
            'data' => $hasil->load('items'),
            'message' => 'Penerimaan pengiriman tercatat',
        ]);
    }

    public function show(Request $request, Pengiriman $pengiriman): JsonResponse
    {
        abort_unless(
            FasilitasAccess::bolehAkses($request->user(), $pengiriman->fasilitas_tujuan_id),
            403,
            'Anda tidak berhak atas data fasilitas ini.'
        );

        return response()->json([
            'data' => $pengiriman->load(['items.obat', 'items.batch']),
            'message' => 'Berhasil',
        ]);
    }
}
