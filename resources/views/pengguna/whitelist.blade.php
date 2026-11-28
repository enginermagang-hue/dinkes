<div
    x-data="tabelAjax('{{ route('pengguna.whitelist') }}')"
    @click.capture="tanganiKlik($event)"
>
    <x-layouts.app :judul="$judul" :subjudul="$deskripsi">
        <x-slot:subjudulHalaman>{{ $deskripsi }}</x-slot:subjudulHalaman>

        <x-slot:aksi>
            <a href="{{ route('pengguna.index') }}" class="btn btn-outline btn-sm btn-normal">
                <i class="ri-arrow-left-line icon-sm" aria-hidden="true"></i>
                Kembali ke pengguna
            </a>
        </x-slot:aksi>

        @if ($errors->any())
            <x-alert jenis="danger">{{ $errors->first() }}</x-alert>
        @endif

        <x-alert jenis="brand">
            <p class="font-semibold">Login Google hanya untuk akun yang masuk whitelist.</p>
            <p class="mt-1 text-sm">
                Penghubungan akun dilakukan manual oleh pengguna setelah login dengan kata sandi.
                Peran yang mewajibkan 2FA tetap harus menyelesaikan verifikasi.
            </p>
        </x-alert>

        <div class="grid items-start gap-6 xl:grid-cols-3">
            <div class="min-w-0 space-y-6 xl:col-span-2">
                <x-table
                    bingkai
                    padat
                    :baris="$daftar->perPage()"
                    judul="Email Diizinkan"
                    deskripsi="Disetujui oleh Administrator Dinas."
                >
                    <x-slot:aksi>
                        <span class="text-hint">{{ $daftar->total() }} email</span>
                    </x-slot:aksi>

                    <x-slot:toolbar>
                        <x-searchbox placeholder="Cari email Google" :value="$cari" />
                    </x-slot:toolbar>

                    <x-slot:kepala>
                        <tr>
                            <th class="table-sticky">Email</th>
                            <th>Pengguna</th>
                            <th>Disetujui</th>
                            <th>Status</th>
                            <th class="num">Aksi</th>
                        </tr>
                    </x-slot:kepala>

                    @include('pengguna.whitelist._baris')

                    <x-slot:kaki>
                        <x-pagination :paginator="$daftar" />
                    </x-slot:kaki>
                </x-table>

                <x-card
                    judul="Akun Google Terhubung"
                    deskripsi="Dihubungkan manual oleh pengguna dari profil."
                >
                    <x-slot:aksi>
                        <span class="text-hint">{{ $terhubung->count() }} akun</span>
                    </x-slot:aksi>

                    <div class="overflow-x-auto">
                        <table class="table table-compact table-head">
                            <thead>
                                <tr>
                                    <th class="table-sticky">Pengguna</th>
                                    <th>Email Provider</th>
                                    <th>Provider ID</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody class="table-rows">
                                @forelse ($terhubung as $tautan)
                                    <tr class="table-row-hover">
                                        <td class="table-sticky">
                                            {{ $tautan->user?->name ?? 'Pengguna dihapus' }}
                                            <span class="block font-mono text-xs text-slate-500">
                                                {{ $tautan->user?->username ?? '—' }}
                                            </span>
                                        </td>
                                        <td class="font-mono text-xs">{{ $tautan->email_provider ?? '—' }}</td>
                                        <td class="font-mono text-xs">
                                            {{ \Illuminate\Support\Str::limit((string) $tautan->provider_user_id, 18) }}
                                        </td>
                                        <td>
                                            <x-badge :jenis="$tautan->aktif ? 'success' : 'neutral'">
                                                {{ $tautan->aktif ? 'Aktif' : 'Nonaktif' }}
                                            </x-badge>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-slate-500">
                                            Belum ada akun Google yang ditautkan.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </x-card>
            </div>

            <div class="space-y-6 xl:sticky xl:top-6">
                <x-card judul="Tambah Email">
                    <form method="POST" action="{{ route('pengguna.whitelist.store') }}" class="space-y-3">
                        @csrf
                        <x-field
                            name="email"
                            label="Email Google"
                            type="email"
                            maxlength="150"
                            placeholder="nama@gmail.com"
                            wajib
                        />
                        <button type="submit" class="btn btn-primary btn-sm btn-block">
                            Tambah ke whitelist
                        </button>
                    </form>
                </x-card>

                <x-alert jenis="warning">
                    <p class="font-semibold">Administrator dilarang</p>
                    <p class="mt-1 text-sm">
                        Login Google tidak tersedia untuk peran Administrator Dinas. Email yang
                        terhubung dengan akun administrator akan ditolak sistem.
                    </p>
                </x-alert>
            </div>
        </div>
    </x-layouts.app>
</div>
