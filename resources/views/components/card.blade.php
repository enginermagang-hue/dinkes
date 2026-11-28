@props([
    'judul' => null,
    'deskripsi' => null,
    'tone' => 'light',
])

<div {{ $attributes->class(['card', 'dark-surface' => $tone === 'dark']) }}>
    @if ($judul !== null || isset($aksi))
        <div class="card-header">
            <div>
                @if ($judul !== null)
                    <h2 class="card-title">{{ $judul }}</h2>
                @endif
                @if ($deskripsi !== null)
                    <p class="section-desc mt-0.5">{{ $deskripsi }}</p>
                @endif
            </div>
            @isset($aksi)
                <div class="flex flex-wrap items-center gap-2">{{ $aksi }}</div>
            @endisset
        </div>
    @endif

    <div class="card-body">{{ $slot }}</div>

    @isset($kaki)
        <div class="card-footer">{{ $kaki }}</div>
    @endisset
</div>
