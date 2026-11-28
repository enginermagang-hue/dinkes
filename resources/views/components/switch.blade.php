@props([
    'name' => null,
    'label' => null,
    'keterangan' => null,
    'checked' => false,
    'value' => '1',
    'ukuran' => 'md',
    'warna' => null,
])

@php
    $id = $attributes->get('id', 'switch-'.str_replace(['[', ']', '.'], '-', (string) ($name ?? uniqid())));
    $kelas = trim(
        'switch '
        .($ukuran !== 'md' ? 'switch-'.$ukuran.' ' : '')
        .($warna !== null ? 'switch-'.$warna.' ' : '')
    );
@endphp

<label for="{{ $id }}" class="{{ $kelas }}">
    @if ($name !== null)
        <input type="hidden" name="{{ $name }}" value="0" />
    @endif
    <input
        id="{{ $id }}"
        @if ($name !== null) name="{{ $name }}" @endif
        type="checkbox"
        value="{{ $value }}"
        @checked((bool) old($name ?? '_switch', $checked))
        {{ $attributes->except(['class', 'id', 'value']) }}
    />
    <span class="switch-track"><span class="switch-thumb"></span></span>
    <span class="switch-text">
        {{ $label }}
        @if ($keterangan !== null)
            <span class="mt-0.5 block text-xs text-slate-500">{{ $keterangan }}</span>
        @endif
    </span>
</label>
