@php
    $bolehKelola = app(\App\Services\AksesService::class)->bolehAksi('obat.kelola');
@endphp

@foreach ($daftar as $item)
    <tr class="table-row-hover">
        <td class="table-sticky font-mono text-xs">{{ $item->kode }}</td>
        <td>
            {{ $item->nama }}
            @if ($item->kepala_nama)
                <span class="block text-xs text-slate-500">{{ $item->kepala_nama }}</span>
            @endif
        </td>
        <td><x-badge jenis="brand">{{ $item->jenis }}</x-badge></td>
        <td>{{ $item->parent?->nama ?? '—' }}</td>
        <td>
            <x-badge :jenis="$item->status === 'aktif' ? 'success' : 'neutral'">
                {{ $item->status === 'aktif' ? 'Aktif' : 'Nonaktif' }}
            </x-badge>
        </td>
        <td>
            @if ($bolehKelola)
                <div class="flex justify-end gap-1">
                    <button
                        type="button"
                        class="btn btn-ghost btn-2xs btn-normal"
                        @click="bukaUbah(@js(route('master.fasilitas.update', $item)), @js([
                            'kode' => $item->kode,
                            'nama' => $item->nama,
                            'jenis' => $item->jenis,
                            'parent_id' => $item->parent_id,
                            'alamat' => $item->alamat,
                            'telepon' => $item->telepon,
                            'email' => $item->email,
                            'kepala_nama' => $item->kepala_nama,
                        ]))"
                    >
                        Ubah
                    </button>
                    <form method="POST" action="{{ route('master.fasilitas.toggle', $item) }}" x-data="formAjax" @submit.prevent="kirim($event)">
                        @csrf
                        <button type="submit" class="btn btn-ghost btn-2xs btn-normal" :disabled="memproses">
                            <span x-show="memproses" x-cloak class="spinner spinner-sm"></span>
                            {{ $item->status === 'aktif' ? 'Nonaktifkan' : 'Aktifkan' }}
                        </button>
                    </form>
                </div>
            @else
                <span class="text-slate-400">—</span>
            @endif
        </td>
    </tr>
@endforeach
