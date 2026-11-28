<x-layouts.app :judul="$judul" :subjudul="$deskripsi">
    <x-slot:subjudulHalaman>{{ $deskripsi }}</x-slot:subjudulHalaman>

    <x-slot:aksi>
        <a href="{{ route('pengguna.index') }}" class="btn btn-outline btn-sm btn-normal">
            <i class="ri-arrow-left-line icon-sm" aria-hidden="true"></i>
            Kembali
        </a>

        @if ($bolehKelola)
            <a href="{{ route('pengguna.edit', $pengguna) }}" class="btn btn-primary btn-sm">
                <i class="ri-edit-line icon-sm" aria-hidden="true"></i>
                Ubah pengguna
            </a>
        @endif
    </x-slot:aksi>

    @if ($errors->any())
        <x-alert jenis="danger">{{ $errors->first() }}</x-alert>
    @endif

    <x-card>
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="page-title">{{ $pengguna->name }}</h2>
                    <x-badge :jenis="$pengguna->jenisStatus()">{{ $pengguna->labelStatus() }}</x-badge>
                    <x-badge :jenis="$pengguna->two_factor_aktif ? 'success' : 'neutral'">
                        {{ $pengguna->two_factor_aktif ? '2FA aktif' : '2FA belum aktif' }}
                    </x-badge>
                </div>
                <p class="mt-1 text-sm text-slate-500">
                    <span class="font-mono text-xs">{{ $pengguna->username }}</span>
                    &middot; {{ $pengguna->roles->map(fn ($role) => $labelPeran[$role->name] ?? $role->name)->implode(', ') ?: 'Tanpa peran' }}
                    &middot; {{ $pengguna->fasilitasUtama?->nama ?? 'Tanpa fasilitas utama' }}
                </p>
                <p class="text-xs text-slate-500">
                    Login terakhir:
                    {{ $pengguna->last_login_at?->format('d M Y H:i') ?? 'belum pernah' }}
                    @if ($pengguna->last_login_ip !== null)
                        &middot; {{ $pengguna->last_login_ip }}
                    @endif
                </p>
            </div>
        </div>
    </x-card>

    <div class="grid items-start gap-6 xl:grid-cols-3">
        <div class="min-w-0 space-y-6 xl:col-span-2">
            <x-card judul="Profil" deskripsi="Data akun.">
                <div class="grid gap-3 text-sm sm:grid-cols-2">
                    <div>
                        <p class="field-label">Nama lengkap</p>
                        <p class="font-medium">{{ $pengguna->name }}</p>
                    </div>
                    <div>
                        <p class="field-label">Username</p>
                        <p class="font-mono text-xs">{{ $pengguna->username }}</p>
                    </div>
                    <div>
                        <p class="field-label">Email</p>
                        <p>{{ $pengguna->email }}</p>
                    </div>
                    <div>
                        <p class="field-label">Fasilitas utama</p>
                        <p>{{ $pengguna->fasilitasUtama?->nama ?? '—' }}</p>
                    </div>
                    <div>
                        <p class="field-label">Login terakhir</p>
                        <p>{{ $pengguna->last_login_at?->format('d M Y H:i') ?? 'Belum pernah' }}</p>
                    </div>
                    <div>
                        <p class="field-label">Dibuat</p>
                        <p>{{ $pengguna->created_at?->format('d M Y') ?? '—' }}</p>
                    </div>
                </div>
            </x-card>

            <x-card
                judul="Peran dan Penugasan"
                deskripsi="Hak akses mengikuti peran; cakupan data mengikuti fasilitas."
            >
                <div class="overflow-x-auto">
                    <table class="table table-compact">
                        <thead>
                            <tr>
                                <th>Peran</th>
                                <th>Kode</th>
                                <th>Cakupan</th>
                            </tr>
                        </thead>
                        <tbody class="table-rows">
                            @forelse ($pengguna->roles as $role)
                                <tr>
                                    <td>{{ $labelPeran[$role->name] ?? $role->name }}</td>
                                    <td class="font-mono text-xs">{{ $role->name }}</td>
                                    <td class="text-xs">{{ $cakupanPeran[$role->name] ?? '—' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="text-slate-500">Belum memiliki peran.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-4 flex flex-wrap items-center gap-2">
                    <span class="field-label mb-0">Fasilitas:</span>
                    @if ($pengguna->fasilitas->isEmpty())
                        <span class="text-sm text-slate-500">Belum ada penugasan.</span>
                    @else
                        @foreach ($pengguna->fasilitas as $fasilitas)
                            <x-badge :jenis="$fasilitas->id === $pengguna->fasilitas_utama_id ? 'brand' : 'neutral'">
                                {{ $fasilitas->nama }}
                                @if ($fasilitas->id === $pengguna->fasilitas_utama_id)
                                    (utama)
                                @endif
                            </x-badge>
                        @endforeach
                    @endif
                </div>
            </x-card>

            <x-card judul="Audit Terakhir" deskripsi="Sepuluh aktivitas terbaru akun ini.">
                <x-slot:aksi>
                    @bolehAksi('audit.lihat')
                        <a
                            href="{{ route('audit.index', ['pengguna_id' => $pengguna->id]) }}"
                            class="text-sm text-brand-600 hover:underline"
                        >
                            Lihat semua
                        </a>
                    @endbolehAksi
                </x-slot:aksi>

                <div class="overflow-x-auto">
                    <table class="table table-compact table-head">
                        <thead>
                            <tr>
                                <th>Waktu</th>
                                <th>Aksi</th>
                                <th>Entitas</th>
                                <th>Ringkasan</th>
                                <th>IP</th>
                            </tr>
                        </thead>
                        <tbody class="table-rows">
                            @forelse ($audit as $log)
                                <tr>
                                    <td class="whitespace-nowrap text-xs">{{ $log->created_at?->format('d M Y H:i') }}</td>
                                    <td>
                                        <x-badge :jenis="$log->jenisAksi()">{{ $log->labelAksi() }}</x-badge>
                                    </td>
                                    <td class="text-xs">{{ $log->entitas }}</td>
                                    <td class="text-xs">{{ $log->ringkasan() }}</td>
                                    <td class="font-mono text-xs">{{ $log->ip_address ?? '—' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-slate-500">Belum ada aktivitas tercatat.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-card>
        </div>

        <div class="space-y-6 xl:sticky xl:top-6">
            <x-card judul="Keamanan">
                <dl class="space-y-2 text-sm">
                    <div class="flex items-center justify-between gap-2">
                        <dt class="text-slate-500">2FA</dt>
                        <dd>
                            <x-badge :jenis="$pengguna->two_factor_aktif ? 'success' : 'neutral'">
                                {{ $pengguna->two_factor_aktif ? 'TOTP aktif' : 'Belum aktif' }}
                            </x-badge>
                        </dd>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <dt class="text-slate-500">Login terakhir</dt>
                        <dd class="font-medium">
                            {{ $pengguna->last_login_at?->format('d M Y H:i') ?? 'Belum pernah' }}
                        </dd>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <dt class="text-slate-500">IP terakhir</dt>
                        <dd class="font-mono text-xs">{{ $pengguna->last_login_ip ?? '—' }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <dt class="text-slate-500">Google terhubung</dt>
                        <dd>
                            @if ($google !== null)
                                <x-badge jenis="brand">{{ $google->email_provider ?? 'Aktif' }}</x-badge>
                            @else
                                <x-badge jenis="neutral">Belum terhubung</x-badge>
                            @endif
                        </dd>
                    </div>
                </dl>

                @if ($bolehKelola)
                    <div class="mt-4 flex flex-col gap-2">
                        @if ($pengguna->status === \App\Models\User::STATUS_AKTIF)
                            <button
                                type="button"
                                class="btn btn-danger btn-sm"
                                @click="$dispatch('buka-modal', 'kunci-pengguna')"
                            >
                                Kunci akun
                            </button>

                            <form
                                method="POST"
                                action="{{ route('pengguna.status', $pengguna) }}"
                                onsubmit="return confirm('Nonaktifkan akun ini?')"
                            >
                                @csrf
                                <input type="hidden" name="status" value="{{ \App\Models\User::STATUS_NONAKTIF }}" />
                                <button type="submit" class="btn btn-outline btn-sm btn-normal w-full">
                                    Nonaktifkan akun
                                </button>
                            </form>
                        @else
                            <form method="POST" action="{{ route('pengguna.status', $pengguna) }}">
                                @csrf
                                <input type="hidden" name="status" value="{{ \App\Models\User::STATUS_AKTIF }}" />
                                <button type="submit" class="btn btn-primary btn-sm w-full">
                                    Aktifkan akun
                                </button>
                            </form>
                        @endif

                        @if ($pengguna->two_factor_aktif)
                            <form
                                method="POST"
                                action="{{ route('pengguna.reset-2fa', $pengguna) }}"
                                onsubmit="return confirm('Reset 2FA pengguna ini?')"
                            >
                                @csrf
                                <button type="submit" class="btn btn-outline btn-sm btn-normal w-full">
                                    Reset 2FA
                                </button>
                            </form>
                        @endif

                        @if ($google !== null)
                            <form
                                method="POST"
                                action="{{ route('pengguna.google.putuskan', $pengguna) }}"
                                onsubmit="return confirm('Putuskan tautan Google pengguna ini?')"
                            >
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-outline btn-sm btn-normal w-full">
                                    Putuskan Google
                                </button>
                            </form>
                        @endif
                    </div>
                @endif
            </x-card>

            <x-alert jenis="brand">
                <p class="font-semibold">Login Google</p>
                <p class="mt-1 text-sm">
                    Hanya untuk peran non-administrator dan email harus ada di whitelist.
                    Peran wajib 2FA tetap harus menyelesaikan verifikasi setelah login.
                </p>
                @bolehAksi('pengguna.kelola')
                    <a href="{{ route('pengguna.whitelist') }}" class="btn btn-soft btn-xs mt-3 text-brand-700">
                        Kelola whitelist
                    </a>
                @endbolehAksi
            </x-alert>
        </div>
    </div>

    @if ($bolehKelola && $pengguna->status === \App\Models\User::STATUS_AKTIF)
        <x-modal
            nama="kunci-pengguna"
            judul="Kunci akun ini?"
            deskripsi="Akun tidak dapat login sampai dibuka administrator."
        >
            <form
                method="POST"
                action="{{ route('pengguna.status', $pengguna) }}"
                class="flex min-h-0 flex-1 flex-col gap-3"
            >
                @csrf
                <input type="hidden" name="status" value="{{ \App\Models\User::STATUS_TERKUNCI }}" />

                <div class="modal-scroll">
                    <x-textarea
                        name="alasan"
                        label="Alasan"
                        :baris="2"
                        value="Permintaan pengguna, dugaan akses tidak sah."
                        wajib
                        hint="Contoh: permintaan pengguna atau dugaan akses tidak sah."
                    />
                </div>

                <div class="modal-foot">
                    <button
                        type="button"
                        class="btn btn-secondary btn-sm btn-normal"
                        @click="$dispatch('tutup-modal', 'kunci-pengguna')"
                    >
                        Batal
                    </button>
                    <button type="submit" class="btn btn-danger btn-sm">Kunci akun</button>
                </div>
            </form>
        </x-modal>
    @endif
</x-layouts.app>
