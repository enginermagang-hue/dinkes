@php
    $bolehKelola = app(\App\Services\AksesService::class)->bolehAksi('obat.kelola');
@endphp

@foreach ($daftar as $item)
    <tr class="table-row-hover">
        <td class="table-sticky">{{ $item->nama }}</td>
        <td><x-badge jenis="brand">{{ $item->jenis_fasilitas }}</x-badge></td>
        <td>
            {{ $item->berlaku_mulai->format('d M Y') }}
            <span class="block text-xs text-slate-500">s.d. {{ $item->berlaku_sampai?->format('d M Y') ?? '—' }}</span>
        </td>
        <td class="num">{{ $item->items_count }} item</td>
        <td>
            <x-badge :jenis="$item->aktif ? 'success' : 'neutral'">
                {{ $item->aktif ? 'Aktif' : 'Nonaktif' }}
            </x-badge>
        </td>
        <td>
            <div class="flex justify-end gap-1">
                <a href="{{ route('master.formularium.kelola', $item) }}" class="btn btn-ghost btn-2xs btn-normal">
                    Kelola
                </a>
                @if ($bolehKelola)
                    <button
                        type="button"
                        class="btn btn-ghost btn-2xs btn-normal"
                        @click="bukaUbah(@js(route('master.formularium.update', $item)), @js([
                            'nama' => $item->nama,
                            'jenis_fasilitas' => $item->jenis_fasilitas,
                            'berlaku_mulai' => $item->berlaku_mulai->format('Y-m-d'),
                            'berlaku_sampai' => $item->berlaku_sampai?->format('Y-m-d'),
                        ]))"
                    >
                        Ubah
                    </button>
                    <form method="POST" action="{{ route('master.formularium.toggle', $item) }}" x-data="formAjax" @submit.prevent="kirim($event)">
                        @csrf
                        <button type="submit" class="btn btn-ghost btn-2xs btn-normal" :disabled="memproses">
                            <span x-show="memproses" x-cloak class="spinner spinner-sm"></span>
                            {{ $item->aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                        </button>
                    </form>
                @endif
            </div>
        </td>
    </tr>
@endforeach
