@props([
    'nilai' => 0,
    'warna' => null,
    'label' => null,
])

@php
    $persen = max(0, min(100, (int) $nilai));
@endphp

<div {{ $attributes->only('class') }}>
    @if ($label !== null)
        <div class="mb-1 flex items-center justify-between text-xs text-slate-500">
            <span>{{ $label }}</span>
            <span>{{ $persen }}%</span>
        </div>
    @endif

    <div class="progress" role="progressbar" aria-valuenow="{{ $persen }}" aria-valuemin="0" aria-valuemax="100">
        <div class="progress-bar {{ $warna !== null ? 'bg-'.$warna : '' }}" style="width: {{ $persen }}%"></div>
    </div>
</div>
