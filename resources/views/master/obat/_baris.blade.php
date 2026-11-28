@php
    $bolehKelola = app(\App\Services\AksesService::class)->bolehAksi('obat.kelola');
@endphp

@foreach ($daftar as $item)
    <tr class="table-row-hover">
        <td class="table-sticky font-mono text-xs">{{ $item->kode }}</td>
        <td>
            {{ $item->nama_generik }}
            @if ($item->nama_merek)
                <span class="block text-xs text-slate-500">{{ $item->nama_merek }}</span>
            @endif
            @if ($item->kekuatan)
                <span class="block text-xs text-slate-500">{{ $item->kekuatan }} · {{ $item->bentuk_sediaan }}</span>
            @endif
        </td>
        <td>{{ $item->kategoriObat?->nama ?? '—' }}</td>
        <td>{{ $item->satuan?->nama ?? '—' }}</td>
        <td><x-badge jenis="brand">{{ $item->golongan }}</x-badge></td>
        <td class="num">
            {{ $item->harga_count }} harga
            @if ($item->harga_max_harga !== null)
                <span class="block text-xs text-slate-500">Rp {{ number_format((float) $item->harga_max_harga, 0, ',', '.') }}</span>
            @endif
        </td>
        <td>
            <x-badge :jenis="$item->aktif ? 'success' : 'neutral'">
                {{ $item->aktif ? 'Aktif' : 'Nonaktif' }}
            </x-badge>
        </td>
        <td>
            @if ($bolehKelola)
                <div class="flex justify-end gap-1">
                    <button
                        type="button"
                        class="btn btn-ghost btn-2xs btn-normal"
                        @click="bukaUbah(@js(route('master.obat.update', $item)), @js([
                            'kode' => $item->kode,
                            'nama_generik' => $item->nama_generik,
                            'nama_merek' => $item->nama_merek,
                            'kategori_obat_id' => $item->kategori_obat_id,
                            'satuan_id' => $item->satuan_id,
                            'bentuk_sediaan' => $item->bentuk_sediaan,
                            'kekuatan' => $item->kekuatan,
                            'golongan' => $item->golongan,
                            'nomor_izin_edar' => $item->nomor_izin_edar,
                            'konversi_kemasan' => $item->konversi_kemasan,
                            'satuan_kemasan' => $item->satuan_kemasan,
                            'kondisi_simpan' => $item->kondisi_simpan,
                            'lead_time_hari' => $item->lead_time_hari,
                        ]))"
                    >
                        Ubah
                    </button>
                    <form method="POST" action="{{ route('master.obat.toggle', $item) }}" x-data="formAjax" @submit.prevent="kirim($event)">
                        @csrf
                        <button type="submit" class="btn btn-ghost btn-2xs btn-normal" :disabled="memproses">
                            <span x-show="memproses" x-cloak class="spinner spinner-sm"></span>
                            {{ $item->aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                        </button>
                    </form>
                </div>
            @else
                <span class="text-slate-400">—</span>
            @endif
        </td>
    </tr>
@endforeach
