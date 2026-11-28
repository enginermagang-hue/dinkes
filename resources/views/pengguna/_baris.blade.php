@php
    $bolehKelola = app(\App\Services\AksesService::class)->bolehAksi('pengguna.kelola');
    $labelPeran = \Database\Seeders\PeranSeeder::PERAN;
@endphp

@if ($daftar->isEmpty())
    <tr>
        <td colspan="7">
            <x-empty-state
                judul="Belum ada pengguna"
                deskripsi="Tambahkan akun baru beserta peran dan penugasan fasilitas."
            />
        </td>
    </tr>
@endif

@foreach ($daftar as $item)
    @php
        $tambahan = $item->fasilitas->where('id', '!=', $item->fasilitas_utama_id)->count();
    @endphp

    <tr class="table-row-hover">
        <td class="table-sticky">
            <p class="font-medium">{{ $item->name }}</p>
            <p class="font-mono text-xs text-slate-500">{{ $item->username }}</p>
            <p class="text-xs text-slate-500">{{ $item->email }}</p>
        </td>
        <td>
            @forelse ($item->roles as $role)
                <x-badge jenis="brand" class="mb-1">{{ $labelPeran[$role->name] ?? $role->name }}</x-badge>
            @empty
                <span class="text-slate-400">&mdash;</span>
            @endforelse
        </td>
        <td>
            {{ $item->fasilitasUtama?->nama ?? 'Tanpa fasilitas utama' }}
            @if ($tambahan > 0)
                <span class="block text-xs text-slate-500">+{{ $tambahan }} penugasan</span>
            @endif
        </td>
        <td>
            <x-badge :jenis="$item->two_factor_aktif ? 'success' : 'neutral'">
                {{ $item->two_factor_aktif ? 'Ya' : 'Tidak' }}
            </x-badge>
        </td>
        <td class="text-xs">
            @if ($item->last_login_at !== null)
                <span class="block">{{ $item->last_login_at->format('d M Y H:i') }}</span>
                <span class="text-slate-500">{{ $item->last_login_ip ?? 'IP tidak tercatat' }}</span>
            @else
                <span class="text-slate-400">Belum pernah</span>
            @endif
        </td>
        <td>
            <x-badge :jenis="$item->jenisStatus()">{{ $item->labelStatus() }}</x-badge>
        </td>
        <td>
            <div class="flex justify-end gap-1">
                <a href="{{ route('pengguna.show', $item) }}" class="btn btn-ghost btn-2xs btn-normal">
                    Detail
                </a>

                @if ($bolehKelola && ! $item->is(auth()->user()))
                    <form
                        method="POST"
                        action="{{ route('pengguna.status', $item) }}"
                        x-data="formAjax"
                        @submit.prevent="kirim($event)"
                    >
                        @csrf

                        @if ($item->status === \App\Models\User::STATUS_AKTIF)
                            <input type="hidden" name="status" value="{{ \App\Models\User::STATUS_TERKUNCI }}" />
                            <button type="submit" class="btn btn-ghost btn-2xs btn-normal" :disabled="memproses">
                                <span x-show="memproses" x-cloak class="spinner spinner-sm"></span>
                                Kunci
                            </button>
                        @else
                            <input type="hidden" name="status" value="{{ \App\Models\User::STATUS_AKTIF }}" />
                            <button type="submit" class="btn btn-ghost btn-2xs btn-normal" :disabled="memproses">
                                <span x-show="memproses" x-cloak class="spinner spinner-sm"></span>
                                {{ $item->status === \App\Models\User::STATUS_TERKUNCI ? 'Buka' : 'Aktifkan' }}
                            </button>
                        @endif
                    </form>
                @elseif ($bolehKelola)
                    <span class="text-xs text-slate-400">Akun Anda</span>
                @endif
            </div>
        </td>
    </tr>
@endforeach
