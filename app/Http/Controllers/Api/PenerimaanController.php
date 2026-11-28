<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Penerimaan;
use App\Services\Stok\PenerimaanService;
use App\Support\Auth\FasilitasAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class PenerimaanController extends Controller
{
    public function __construct(protected PenerimaanService $penerimaanService) {}

    public function index(Request $request): JsonResponse
    {
        $query = Penerimaan::query()
            ->with('items')
            ->whereHas('lokasiPenyimpanan', function ($lokasi) use ($request): void {
                FasilitasAccess::batasi($lokasi, $request->user(), 'fasilitas_id');
            });

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        return response()->json(['data' => $query->latest('id')->get(), 'message' => 'Berhasil']);
    }

    /**
     * Catat penerimaan barang dan tambahkan ke stok.
     */
    public function store(Request $request, Penerimaan $penerimaan): JsonResponse
    {
        abort_unless($request->user()->can('pengadaan.kelola'), 403, 'Tidak berhak mencatat penerimaan.');

        abort_unless(
            FasilitasAccess::bolehAkses($request->user(), $penerimaan->lokasiPenyimpanan?->fasilitas_id),
            403,
            'Anda tidak berhak atas data fasilitas ini.'
        );

        if ($penerimaan->status !== Penerimaan::STATUS_DRAF) {
            throw ValidationException::withMessages([
                'status' => 'Penerimaan ini sudah diproses.',
            ]);
        }

        $data = $request->validate([
            'baris' => ['required', 'array', 'min:1'],
            'baris.*.po_item_id' => ['required', 'integer', 'exists:po_item,id'],
            'baris.*.jumlah' => ['required', 'integer', 'min:1'],
            'baris.*.nomor_batch' => ['required', 'string', 'max:50'],
            'baris.*.tanggal_expired' => ['required', 'date', 'after:today'],
            'baris.*.harga_satuan' => ['nullable', 'numeric', 'min:0'],
        ]);

        $hasil = $this->penerimaanService->terima($penerimaan, $data['baris']);

        return response()->json([
            'data' => $hasil->load('items'),
            'message' => 'Penerimaan tercatat',
        ], 201);
    }

    public function show(Request $request, Penerimaan $penerimaan): JsonResponse
    {
        abort_unless(
            FasilitasAccess::bolehAkses($request->user(), $penerimaan->lokasiPenyimpanan?->fasilitas_id),
            403,
            'Anda tidak berhak atas data fasilitas ini.'
        );

        return response()->json([
            'data' => $penerimaan->load(['items.obat', 'items.batch']),
            'message' => 'Berhasil',
        ]);
    }
}
