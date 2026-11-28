@props([
    'ukuran' => 'md',
    'label' => 'Memuat',
])

<span
    {{ $attributes->class([trim('spinner '.($ukuran !== 'md' ? 'spinner-'.$ukuran : ''))]) }}
    role="status"
    aria-label="{{ $label }}"
></span>
