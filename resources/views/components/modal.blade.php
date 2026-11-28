@props([
    'nama',
    'judul' => null,
    'deskripsi' => null,
    'ukuran' => 'md',
    'tutupDiLuar' => true,
])

@php
    $lebar = match ($ukuran) {
        'sm' => 'max-w-sm',
        'lg' => 'max-w-2xl',
        'xl' => 'max-w-4xl',
        default => 'max-w-lg',
    };
@endphp

<div
    x-data="{ buka: false }"
    x-init="$watch('buka', (nilai) => { const html = document.documentElement; const n = Math.max(0, (Number(html.dataset.modalTerbuka) || 0) + (nilai ? 1 : -1)); html.dataset.modalTerbuka = n; html.classList.toggle('overflow-hidden', n > 0) })"
    x-on:buka-modal.window="if ($event.detail === '{{ $nama }}') buka = true"
    x-on:tutup-modal.window="if (!$event.detail || $event.detail === '{{ $nama }}') buka = false"
    x-on:keydown.escape.window="buka = false"
    x-show="buka"
    x-cloak
    class="fixed inset-0 z-50 flex items-start justify-center p-4 sm:items-center"
    role="dialog"
    aria-modal="true"
    aria-labelledby="modal-{{ $nama }}-judul"
>
    <div class="modal-backdrop fixed inset-0 bg-slate-900/50" aria-hidden="true" @if ($tutupDiLuar) x-on:click="buka = false" @endif></div>

    <div class="modal-panel card relative flex max-h-[calc(100vh-2rem)] w-full {{ $lebar }} flex-col shadow-xl">
        <div class="card-header shrink-0">
            <div>
                @if ($judul !== null)
                    <h2 class="card-title" id="modal-{{ $nama }}-judul">{{ $judul }}</h2>
                @endif
                @if ($deskripsi !== null)
                    <p class="section-desc mt-0.5">{{ $deskripsi }}</p>
                @endif
            </div>
            <button type="button" class="icon-btn" @click="buka = false" aria-label="Tutup dialog">
                <i class="ri-close-line icon-sm" aria-hidden="true"></i>
            </button>
        </div>

        <div class="card-body flex min-h-0 flex-1 flex-col p-0">{{ $slot }}</div>

        @isset($kaki)
            <div class="card-footer flex shrink-0 flex-wrap justify-end gap-2">{{ $kaki }}</div>
        @endisset
    </div>
</div>
