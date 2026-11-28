@props([
    'name',
    'label' => null,
    'type' => 'text',
    'value' => null,
    'hint' => null,
    'wajib' => false,
    'status' => null,
    'tone' => 'light',
])

@php
    $namaField = (string) $name;
    $id = $attributes->get('id', 'field-'.str_replace(['[', ']', '.'], '-', $namaField));
    $punyaError = isset($errors) && $errors->has($namaField);
    $kelasStatus = $status ?? ($punyaError ? 'error' : null);
    $kelasField = trim('field '.($kelasStatus !== null ? 'field-'.$kelasStatus : ''));
    $teksBantuan = (isset($errors) ? $errors->first($namaField) : null) ?: $hint;
    $kelasBantuan = $punyaError
        ? 'field-error-text'
        : ($kelasStatus !== null ? 'field-'.$kelasStatus.'-text' : 'field-help');
@endphp

<div {{ $attributes->only('class')->class(['w-full']) }}>
    @if ($label !== null)
        <label for="{{ $id }}" class="field-label mb-1">
            {{ $label }}
            @if ($wajib)
                <span class="text-rose-600" aria-hidden="true">*</span>
            @endif
        </label>
    @endif

    @if ($type === 'password')
        <div class="relative" x-data="{ tampil: false }">
            <input
                id="{{ $id }}"
                name="{{ $namaField }}"
                type="password"
                :type="tampil ? 'text' : 'password'"
                @if ($wajib) required aria-required="true" @endif
                {{ $attributes->except(['class', 'id'])->class([$kelasField, 'pr-10']) }}
            />
            <button
                type="button"
                class="absolute right-2 top-1/2 -translate-y-1/2 rounded-md p-1 text-slate-500"
                @click="tampil = !tampil"
                :aria-label="tampil ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
            >
                <i class="icon-sm" :class="tampil ? 'ri-eye-off-line' : 'ri-eye-line'" aria-hidden="true"></i>
            </button>
        </div>
    @else
        <input
            id="{{ $id }}"
            name="{{ $namaField }}"
            type="{{ $type }}"
            @if ($type !== 'file') value="{{ old($namaField, $value) }}" @endif
            @if ($wajib) required aria-required="true" @endif
            @if ($punyaError) aria-invalid="true" @endif
            {{ $attributes->except(['class', 'id'])->class([$kelasField]) }}
        />
    @endif

    @if ($teksBantuan !== null && $teksBantuan !== '')
        <p class="mt-1 {{ $kelasBantuan }}">{{ $teksBantuan }}</p>
    @endif
</div>
