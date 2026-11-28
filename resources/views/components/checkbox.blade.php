@props([
    'name',
    'label' => null,
    'value' => '1',
    'checked' => false,
    'keterangan' => null,
    'ukuran' => 'md',
    'warna' => null,
    'tone' => 'light',
])

@php
    $id = $attributes->get('id', 'check-'.str_replace(['[', ']', '.'], '-', (string) $name));
    $terpilih = old($name, $checked);
    $kelas = trim(
        'check '
        .($ukuran !== 'md' ? 'check-'.$ukuran.' ' : '')
        .($warna !== null ? 'check-'.$warna.' ' : '')
    );
@endphp

<label for="{{ $id }}" class="{{ $kelas }}">
    <input
        id="{{ $id }}"
        name="{{ $name }}"
        type="checkbox"
        value="{{ $value }}"
        @checked((bool) $terpilih)
        {{ $attributes->except(['class', 'id', 'value']) }}
    />
    <span class="check-box"><i class="ri-check-line" aria-hidden="true"></i></span>
    <span>
        {{ $label }}
        @if ($keterangan !== null)
            <span class="mt-0.5 block text-xs text-slate-500">{{ $keterangan }}</span>
        @endif
    </span>
</label>
