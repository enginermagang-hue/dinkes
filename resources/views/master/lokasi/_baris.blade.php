@php
    $bolehKelola = app(\App\Services\AksesService::class)->bolehAksi('obat.kelola');
@endphp

@foreach ($daftar as $item)
    <tr class="table-row-hover">
        <td class="table-sticky">{{ $item->nama }}</td>
        <td>{{ $item->fasilitas?->nama ?? '—' }}</td>
        <td><x-badge jenis="brand">{{ $item->jenis }}</x-badge></td>
        <td>{{ $item->zona ?? '—' }}</td>
        <td>{{ $item->suhu ?? '—' }}</td>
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
                        @click="bukaUbah(@js(route('master.lokasi.update', $item)), @js([
                            'nama' => $item->nama,
                            'fasilitas_id' => $item->fasilitas_id,
                            'jenis' => $item->jenis,
                            'zona' => $item->zona,
                            'suhu' => $item->suhu,
                        ]))"
                    >
                        Ubah
                    </button>
                    <form method="POST" action="{{ route('master.lokasi.toggle', $item) }}" x-data="formAjax" @submit.prevent="kirim($event)">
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
