@props([
    'jenis' => 'brand',
    'ikon' => null,
    'tone' => 'light',
])

@php
    $ikon ??= match ($jenis) {
        'success' => 'ri-checkbox-circle-line',
        'warning' => 'ri-error-warning-line',
        'danger' => 'ri-close-circle-line',
        default => 'ri-information-line',
    };
@endphp

<div {{ $attributes->class(['alert', 'alert-'.$jenis, 'dark-surface' => $tone === 'dark']) }} role="status">
    <div class="flex items-start gap-2">
        <i class="{{ $ikon }} icon-sm" aria-hidden="true"></i>
        <div class="flex-1">{{ $slot }}</div>
    </div>
</div>
