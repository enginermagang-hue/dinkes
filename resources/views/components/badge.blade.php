@props([
    'jenis' => 'neutral',
    'ukuran' => 'md',
    'ikon' => null,
])

@php
    $kelas = trim('badge badge-'.$jenis.' '.($ukuran === 'lg' ? 'badge-lg' : ''));

    // Varian gelap memakai token dark-surface pada kontainer induk.
    $ikon ??= match ($jenis) {
        'success', 'dark-success' => 'ri-checkbox-circle-line',
        'warning', 'dark-warning' => 'ri-error-warning-line',
        'danger', 'dark-danger' => 'ri-close-circle-line',
        default => null,
    };
@endphp

<span {{ $attributes->class([$kelas]) }}>
    @if ($ikon !== null)
        <i class="{{ $ikon }} icon-xs" aria-hidden="true"></i>
    @endif
    {{ $slot }}
</span>
