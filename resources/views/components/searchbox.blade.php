@props([
    'name' => 'cari',
    'value' => '',
    'placeholder' => 'Cari…',
    'model' => 'cari',
    'aksi' => 'muat()',
])

@php
    $id = 'search-'.str_replace(['[', ']', '.'], '-', (string) $name);
@endphp

<div class="relative w-full sm:w-80">
    <i
        class="ri-search-line icon-sm icon-muted pointer-events-none absolute left-3 top-1/2 -translate-y-1/2"
        aria-hidden="true"
    ></i>

    <input
        id="{{ $id }}"
        name="{{ $name }}"
        type="search"
        value="{{ $value }}"
        placeholder="{{ $placeholder }}"
        class="search-field"
        autocomplete="off"
        aria-label="{{ $placeholder }}"
        x-model="{{ $model }}"
        @input.debounce.400ms="{{ $aksi }}"
    />
</div>
