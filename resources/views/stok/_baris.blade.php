@php
    $bolehMutasi = app(\App\Services\AksesService::class)->bolehAksi('stok.mutasi');
@endphp

@if ($daftar->isEmpty())
    <tr>
        <td colspan="8">
            <x-empty-state
                judul="Belum ada data stok"
                deskripsi="Stok muncul setelah master obat dan lokasi penyimpanan terisi."
            />
        </td>
    </tr>
@endif

@foreach ($daftar as $item)
    @php
        $batchTerdekat = $item->batch->first();
        $dataMutasi = [
            'lokasi' => $item->lokasi_penyimpanan_id,
            'obat' => $item->obat_id,
            'nama' => $item->obat?->nama_generik,
            'satuan' => $item->obat?->satuan?->nama,
            'saldo' => $item->jumlah,
        ];
    @endphp

    <tr class="table-row-hover">
        <td class="table-sticky font-mono text-xs">{{ $item->obat?->kode ?? '—' }}</td>
        <td>
            {{ $item->obat?->nama_generik ?? 'Obat tidak ditemukan' }}
            @if ($item->obat?->nama_merek)
                <span class="block text-xs text-slate-500">{{ $item->obat->nama_merek }}</span>
            @endif
            <span class="block text-xs text-slate-500">
                {{ $item->lokasiPenyimpanan?->nama ?? 'Tanpa lokasi' }}
                &middot; {{ $item->lokasi_rak ?? 'Tanpa rak' }}
            </span>
        </td>
        <td class="num font-medium">{{ number_format($item->jumlah, 0, ',', '.') }}</td>
        <td class="num">{{ number_format($item->stok_min, 0, ',', '.') }}</td>
        <td class="num">{{ number_format($item->rop, 0, ',', '.') }}</td>
        <td>
            <x-badge :jenis="$item->jenisStatus()">{{ $item->labelStatus() }}</x-badge>
        </td>
        <td class="text-xs">
            @if ($batchTerdekat !== null)
                <span class="block font-medium">{{ $batchTerdekat->nomor_batch }}</span>
                <span class="text-slate-500">{{ $batchTerdekat->tanggal_expired?->format('d M Y') }}</span>
            @else
                <span class="text-slate-400">&mdash;</span>
            @endif
        </td>
        <td>
            <div class="flex justify-end gap-1">
                <button
                    type="button"
                    class="btn btn-ghost btn-2xs btn-normal"
                    @click="$dispatch('pilih-stok', { url: @js(route('stok.kartu', $item)) })"
                >
                    Kartu
                </button>

                @if ($bolehMutasi)
                    <button
                        type="button"
                        class="btn btn-ghost btn-2xs btn-normal"
                        @click="$dispatch('buka-mutasi', @js($dataMutasi))"
                    >
                        Mutasi
                    </button>
                @endif
            </div>
        </td>
    </tr>
@endforeach
