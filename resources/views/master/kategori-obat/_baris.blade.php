@php
    $bolehKelola = app(\App\Services\AksesService::class)->bolehAksi('obat.kelola');
@endphp

@foreach ($daftar as $item)
    <tr class="table-row-hover">
        <td class="table-sticky font-mono text-xs">{{ $item->kode }}</td>
        <td>{{ $item->nama }}</td>
        <td class="num">{{ $item->obat_count }}</td>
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
                        @click="bukaUbah(@js(route('master.kategori.update', $item)), @js(['kode' => $item->kode, 'nama' => $item->nama]))"
                    >
                        Ubah
                    </button>
                    <form method="POST" action="{{ route('master.kategori.toggle', $item) }}" x-data="formAjax" @submit.prevent="kirim($event)">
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
