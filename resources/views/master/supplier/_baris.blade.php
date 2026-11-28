@php
    $bolehKelola = app(\App\Services\AksesService::class)->bolehAksi('obat.kelola');
@endphp

@foreach ($daftar as $item)
    <tr class="table-row-hover">
        <td class="table-sticky font-mono text-xs">{{ $item->kode }}</td>
        <td>
            {{ $item->nama }}
            @if ($item->email)
                <span class="block text-xs text-slate-500">{{ $item->email }}</span>
            @endif
        </td>
        <td>
            {{ $item->kontak_person ?? '—' }}
            @if ($item->telepon)
                <span class="block text-xs text-slate-500">{{ $item->telepon }}</span>
            @endif
        </td>
        <td class="num">{{ $item->lead_time_hari }} hari</td>
        <td class="num">{{ $item->obat_harga_count }}</td>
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
                        @click="bukaUbah(@js(route('master.supplier.update', $item)), @js([
                            'kode' => $item->kode,
                            'nama' => $item->nama,
                            'npwp' => $item->npwp,
                            'telepon' => $item->telepon,
                            'email' => $item->email,
                            'kontak_person' => $item->kontak_person,
                            'lead_time_hari' => $item->lead_time_hari,
                            'alamat' => $item->alamat,
                        ]))"
                    >
                        Ubah
                    </button>
                    <form method="POST" action="{{ route('master.supplier.toggle', $item) }}" x-data="formAjax" @submit.prevent="kirim($event)">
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
