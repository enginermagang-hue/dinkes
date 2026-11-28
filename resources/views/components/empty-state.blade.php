@props([
    'judul' => 'Belum ada data',
    'deskripsi' => null,
    'ikon' => 'ri-inbox-line',
])

<div {{ $attributes->class(['empty-state']) }}>
    <span class="icon-btn mx-auto bg-slate-100 text-slate-500">
        <i class="{{ $ikon }} icon-lg" aria-hidden="true"></i>
    </span>

    <p class="mt-3 text-sm font-medium text-slate-700">{{ $judul }}</p>

    @if ($deskripsi !== null)
        <p class="field-help">{{ $deskripsi }}</p>
    @endif

    @isset($aksi)
        <div class="mt-4">{{ $aksi }}</div>
    @endisset
</div>
