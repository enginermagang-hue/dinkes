@props([
    'judul' => null,
    'subjudul' => null,
])

@php
    $pengguna = auth()->user();
    $inisial = collect(explode(' ', (string) $pengguna?->name))
        ->filter()
        ->take(2)
        ->map(fn (string $bagian): string => mb_strtoupper(mb_substr($bagian, 0, 1)))
        ->implode('');
    $peranUtama = $pengguna?->getRoleNames()->first();
    $menu = app(\App\Services\AksesService::class)->menuTerlihat(
        require resource_path('views/components/layouts/nav.php')
    );
@endphp

<!doctype html>
<html lang="id">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <meta name="csrf-token" content="{{ csrf_token() }}" />
        <title>{{ $judul ? $judul.' - ' : '' }}{{ config('app.name') }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="app-page" x-data="appShell()">
        <div class="app-shell">
            <aside
                data-nav
                class="fixed inset-y-0 left-0 z-50 flex w-64 -translate-x-full flex-col overflow-hidden bg-slate-900 text-slate-300 transition-transform lg:translate-x-0"
                :class="navTerbuka ? 'translate-x-0' : ''"
                aria-label="Navigasi utama"
            >
                <div class="sidebar-head flex h-[57px] shrink-0 items-center gap-3 border-b border-slate-800 px-4">
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-brand-600 font-bold text-white">
                        S
                    </div>
                    <div class="sidebar-brand-text">
                        <p class="text-sm font-semibold text-white">{{ config('app.name') }}</p>
                        <p class="text-[11px] uppercase tracking-widest text-slate-500">SMSOD</p>
                    </div>
                </div>

                <div class="sidebar-scroll flex-1 overflow-y-auto px-2 py-3">
                    @foreach ($menu as $item)
                        @if (isset($item['seksi']))
                            <p class="sidebar-section-label mb-2 mt-4 px-3 text-[11px] uppercase tracking-widest text-slate-500">
                                {{ $item['seksi'] }}
                            </p>
                        @endif

                        <a
                            href="{{ route($item['route']) }}"
                            title="{{ $item['label'] }}"
                            class="nav-item {{ request()->routeIs($item['aktif']) ? 'nav-item-active' : '' }}"
                        >
                            <i class="{{ $item['ikon'] }} icon-sm {{ request()->routeIs($item['aktif']) ? '' : 'icon-muted' }}" aria-hidden="true"></i>
                            <span data-nav-label>{{ $item['label'] }}</span>
                        </a>
                    @endforeach
                </div>

                <div class="sidebar-footer-note border-t border-slate-800 p-3 text-[11px] text-slate-500">
                    {{ $peranUtama ?? 'Tanpa peran' }}
                </div>
            </aside>

            <div
                x-show="navTerbuka"
                x-cloak
                data-nav-backdrop
                class="fixed inset-0 z-40 bg-slate-900/50 lg:hidden"
                @click="tutupNav()"
                aria-hidden="true"
            ></div>

            <div class="app-body app-content">
                <header class="sticky top-0 z-30 flex h-[57px] items-center justify-between gap-3 border-b border-slate-200 bg-white px-4 lg:px-6">
                    <div class="flex min-w-0 items-center gap-2">
                        <button
                            type="button"
                            class="btn btn-outline btn-normal btn-quiet btn-md btn-icon lg:hidden"
                            @click="togelNav()"
                            aria-label="Buka menu"
                        >
                            <i class="ri-menu-line icon-sm" aria-hidden="true"></i>
                        </button>

                        <button
                            type="button"
                            class="btn btn-outline btn-normal btn-quiet btn-md btn-icon hidden lg:inline-flex"
                            @click="togelMini()"
                            aria-label="Kecilkan sidebar"
                        >
                            <i class="ri-menu-fold-line icon-sm" aria-hidden="true"></i>
                        </button>

                        <p class="truncate text-xs text-slate-500">{{ $subjudul ?? 'Dinas Kesehatan Kabupaten/Kota' }}</p>
                    </div>

                    <div class="flex items-center gap-2 sm:gap-3">
                        <details class="relative" x-data="{ buka: false }" @click.outside="buka = false" @toggle="buka = $event.target.open">
                            <summary class="flex cursor-pointer list-none items-center gap-2 rounded-lg border border-slate-200 px-2 py-1.5 text-slate-600 hover:bg-slate-50">
                                <span class="flex h-8 w-8 items-center justify-center rounded-full bg-brand-100 text-sm font-semibold text-brand-700">
                                    {{ $inisial !== '' ? $inisial : 'U' }}
                                </span>
                                <span class="hidden text-left sm:block">
                                    <span class="block text-sm font-medium leading-tight">{{ $pengguna?->name }}</span>
                                    <span class="block text-[11px] leading-tight text-slate-500">{{ $peranUtama ?? 'Pengguna' }}</span>
                                </span>
                                <i class="ri-arrow-down-s-line icon-xs chevron text-slate-400" aria-hidden="true"></i>
                            </summary>
                            <div class="card dropdown-panel absolute right-0 mt-2 w-56 p-2 shadow-lg">
                                <a href="{{ route('two-factor.setup') }}" class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm hover:bg-slate-50">
                                    <i class="ri-shield-keyhole-line icon-sm icon-muted" aria-hidden="true"></i>
                                    <span>Keamanan akun</span>
                                </a>
                                <a href="{{ route('google.link') }}" class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm hover:bg-slate-50">
                                    <i class="ri-google-line icon-sm icon-muted" aria-hidden="true"></i>
                                    <span>Hubungkan Google</span>
                                </a>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="nav-item nav-item-danger w-full text-sm">
                                        <i class="ri-logout-box-line icon-sm" aria-hidden="true"></i>
                                        <span>Keluar</span>
                                    </button>
                                </form>
                            </div>
                        </details>
                    </div>
                </header>

                <main class="flex-1 space-y-6 p-4 lg:p-6">
                    @if ($judul !== null || isset($header))
                        <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                            <div>
                                @if ($judul !== null)
                                    <h1 class="page-title">{{ $judul }}</h1>
                                @endif
                                @if (isset($subjudulHalaman))
                                    <p class="page-subtitle">{{ $subjudulHalaman }}</p>
                                @endif
                            </div>
                            @isset($aksi)
                                <div class="flex flex-wrap gap-2">{{ $aksi }}</div>
                            @endisset
                        </div>
                    @endif

                    @if (session('status'))
                        <x-alert jenis="success">{{ session('status') }}</x-alert>
                    @endif

                    {{ $slot }}
                </main>

                <footer class="border-t border-slate-200 px-4 py-3 text-xs text-slate-500 lg:px-6">
                    {{ config('app.name') }} &middot; Sistem Manajemen Stok Obat dan BMHP Daerah
                </footer>
            </div>
        </div>

        <div
            class="fixed bottom-6 right-6 z-50 flex w-80 flex-col gap-2"
            x-data="toastStack()"
            @notify.window="tampilkan($event.detail.pesan, $event.detail.jenis)"
            aria-live="polite"
        >
            <template x-for="toast in daftar" :key="toast.id">
                <div
                    class="toast toast-enter"
                    :class="'toast-' + toast.jenis"
                    role="status"
                >
                    <i class="ri-information-line icon-sm" aria-hidden="true"></i>
                    <span class="flex-1" x-text="toast.pesan"></span>
                    <button type="button" class="toast-close" @click="hapus(toast.id)" aria-label="Tutup notifikasi">
                        <i class="ri-close-line icon-xs" aria-hidden="true"></i>
                    </button>
                </div>
            </template>
        </div>
    </body>
</html>
