@php
    $namaObat = $terpilih?->obat?->nama_generik;
    $subjudul = $terpilih === null
        ? 'Pilih salah satu item pada tabel saldo untuk melihat riwayat mutasi.'
        : collect([
            $terpilih->lokasiPenyimpanan?->nama,
            $terpilih->obat?->satuan?->nama,
            $terpilih->lokasi_rak ? 'Rak '.$terpilih->lokasi_rak : null,
        ])->filter()->implode(' · ');
@endphp

<x-card
    :judul="$namaObat !== null ? 'Kartu Stok: '.$namaObat : 'Kartu Stok'"
    :deskripsi="$subjudul"
>
    @if ($terpilih === null || $mutasi->isEmpty())
        <x-empty-state
            judul="Belum ada mutasi"
            deskripsi="Mutasi muncul setelah penerimaan, pengiriman, atau penyesuaian tercatat."
            ikon="ri-file-list-3-line"
        />
    @else
        <div class="overflow-x-auto">
            <table class="table table-compact table-head">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Dokumen</th>
                        <th>Jenis</th>
                        <th class="num">Masuk</th>
                        <th class="num">Keluar</th>
                        <th class="num">Saldo</th>
                    </tr>
                </thead>
                <tbody class="table-rows">
                    @foreach ($mutasi as $baris)
                        <tr>
                            <td class="whitespace-nowrap text-xs">
                                {{ $baris->tanggal?->format('d M Y') }}
                            </td>
                            <td class="text-xs">
                                {{ $baris->keterangan ?: strtoupper((string) $baris->sumber) }}
                                @if ($baris->batch !== null)
                                    <span class="block text-slate-500">{{ $baris->batch->nomor_batch }}</span>
                                @endif
                            </td>
                            <td class="text-xs">{{ $baris->labelJenis() }}</td>
                            <td class="num text-emerald-600">
                                {{ $baris->jumlah > 0 ? number_format($baris->jumlah, 0, ',', '.') : '0' }}
                            </td>
                            <td class="num text-rose-600">
                                {{ $baris->jumlah < 0 ? number_format(abs($baris->jumlah), 0, ',', '.') : '0' }}
                            </td>
                            <td class="num">{{ number_format($baris->saldo_sesudah, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <p class="mt-3 text-xs text-slate-500">
            Bersumber dari buku besar mutasi stok, bukan rekap manual.
        </p>
    @endif
</x-card>
