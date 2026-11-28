@php
    $penggunaPerEmail ??= \App\Models\User::query()
        ->whereNotNull('email')
        ->get(['id', 'name', 'username', 'email'])
        ->mapWithKeys(fn (\App\Models\User $pengguna): array => [
            mb_strtolower((string) $pengguna->email) => $pengguna,
        ]);
@endphp

@if ($daftar->isEmpty())
    <tr>
        <td colspan="5">
            <x-empty-state
                judul="Belum ada email whitelist"
                deskripsi="Tambahkan email Google yang diizinkan login."
            />
        </td>
    </tr>
@endif

@foreach ($daftar as $item)
    @php($penggunaTertaut = $penggunaPerEmail->get(mb_strtolower($item->email)))

    <tr class="table-row-hover">
        <td class="table-sticky font-mono text-xs">{{ $item->email }}</td>
        <td class="text-xs">
            @if ($penggunaTertaut !== null)
                {{ $penggunaTertaut->name }}
                <span class="block text-slate-500">{{ $penggunaTertaut->username }}</span>
            @else
                <span class="text-slate-400">Belum terhubung</span>
            @endif
        </td>
        <td class="text-xs text-slate-500">
            {{ $item->penyetuju?->name ?? 'Sistem' }}
            &middot; {{ $item->disetujui_at?->format('d M Y') ?? '—' }}
        </td>
        <td>
            <x-badge :jenis="$item->aktif ? 'success' : 'neutral'">
                {{ $item->aktif ? 'Aktif' : 'Nonaktif' }}
            </x-badge>
        </td>
        <td>
            <div class="flex justify-end gap-1">
                <form
                    method="POST"
                    action="{{ route('pengguna.whitelist.toggle', $item) }}"
                    x-data="formAjax"
                    @submit.prevent="kirim($event)"
                >
                    @csrf
                    <button type="submit" class="btn btn-ghost btn-2xs btn-normal" :disabled="memproses">
                        <span x-show="memproses" x-cloak class="spinner spinner-sm"></span>
                        {{ $item->aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                    </button>
                </form>

                <form
                    method="POST"
                    action="{{ route('pengguna.whitelist.destroy', $item) }}"
                    x-data="formAjax"
                    @submit.prevent="if (confirm('Hapus email ini dari whitelist?')) kirim($event)"
                >
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-ghost btn-2xs btn-normal text-rose-600" :disabled="memproses">
                        <span x-show="memproses" x-cloak class="spinner spinner-sm"></span>
                        Hapus
                    </button>
                </form>
            </div>
        </td>
    </tr>
@endforeach
