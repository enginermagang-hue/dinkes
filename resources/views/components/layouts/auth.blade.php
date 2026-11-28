@props([
    'judul' => null,
    'deskripsi' => null,
])

<!doctype html>
<html lang="id">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <meta name="csrf-token" content="{{ csrf_token() }}" />
        <title>{{ $judul ?? 'Masuk' }} - {{ config('app.name') }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="app-page">
        <div class="grid min-h-screen lg:grid-cols-2">
            <section class="hidden flex-col justify-between bg-brand-700 p-10 text-white lg:flex">
                <div>
                    <p class="text-sm uppercase tracking-widest text-brand-200">Sistem Daerah</p>
                    <h1 class="mt-3 text-3xl font-bold">{{ config('app.name') }}</h1>
                    <p class="mt-2 text-brand-100">Sistem Manajemen Stok Obat dan BMHP Daerah</p>
                </div>
                <div class="space-y-3 text-sm text-brand-100">
                    <p>Dinas Kesehatan Kabupaten/Kota</p>
                    <p>Akses dibatasi sesuai peran dan fasilitas.</p>
                </div>
            </section>

            <section class="flex items-center justify-center p-6">
                <div class="w-full max-w-md">
                    <div class="mb-6">
                        <h2 class="text-2xl font-semibold">{{ $judul ?? 'Masuk ke aplikasi' }}</h2>
                        @if ($deskripsi !== null)
                            <p class="mt-1 text-sm text-slate-500">{{ $deskripsi }}</p>
                        @endif
                    </div>

                    @if (session('status'))
                        <x-alert jenis="success" class="mb-4">{{ session('status') }}</x-alert>
                    @endif

                    {{ $slot }}
                </div>
            </section>
        </div>
    </body>
</html>
