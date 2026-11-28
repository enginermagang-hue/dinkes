@props([
    'label',
    'nilai',
    'keterangan' => null,
    'ikon' => null,
    'ukuran' => 'md',
    'warnaNilai' => null,
    'tren' => null,
    'arahTren' => 'naik',
    'progres' => null,
    'tone' => 'light',
])

@php
    $kelas = trim('kpi '.($ukuran !== 'md' ? 'kpi-'.$ukuran.' ' : ''));
    $kelasNilai = trim('kpi-value '.($warnaNilai !== null ? 'text-'.$warnaNilai : ''));
    $ikonTren = $arahTren === 'naik' ? 'ri-arrow-up-line' : 'ri-arrow-down-line';
    $warnaTren = $arahTren === 'naik' ? 'text-emerald-600' : 'text-rose-600';
@endphp

<div {{ $attributes->class([$kelas, 'dark-surface' => $tone === 'dark']) }}>
    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
            <p class="kpi-label">{{ $label }}</p>
            <p class="{{ $kelasNilai }}">{{ $nilai }}</p>

            @if ($keterangan !== null)
                <p class="text-hint mt-1">{{ $keterangan }}</p>
            @endif

            @if ($tren !== null)
                <p class="mt-1 flex items-center gap-1 text-xs {{ $warnaTren }}">
                    <i class="{{ $ikonTren }} icon-xs" aria-hidden="true"></i> {{ $tren }}
                </p>
            @endif
        </div>

        @if ($ikon !== null)
            <span class="icon-btn">
                <i class="{{ $ikon }} icon-sm" aria-hidden="true"></i>
            </span>
        @endif
    </div>

    @if ($progres !== null)
        <div class="progress mt-3">
            <div class="progress-bar" style="width: {{ max(0, min(100, (int) $progres)) }}%"></div>
        </div>
    @endif
</div>
