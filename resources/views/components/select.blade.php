@props([
    'name',
    'label' => null,
    'value' => null,
    'options' => null,
    'hint' => null,
    'placeholder' => null,
    'wajib' => false,
    'status' => null,
    'tomSelect' => false,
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
    $terpilih = old($namaField, $value);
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

    <select
        id="{{ $id }}"
        name="{{ $namaField }}"
        @if ($wajib) required aria-required="true" @endif
        @if ($punyaError) aria-invalid="true" @endif
        @if ($tomSelect) data-tom-select @endif
        {{ $attributes->except(['class', 'id', 'placeholder', 'options'])->class([$kelasField]) }}
    >
        @if ($placeholder !== null)
            <option value="">{{ $placeholder }}</option>
        @endif

        @if (is_array($options))
            @foreach ($options as $nilai => $teks)
                <option value="{{ $nilai }}" @selected((string) $terpilih === (string) $nilai)>{{ $teks }}</option>
            @endforeach
        @else
            {{ $slot }}
        @endif
    </select>

    @if ($teksBantuan !== null && $teksBantuan !== '')
        <p class="mt-1 {{ $kelasBantuan }}">{{ $teksBantuan }}</p>
    @endif
</div>
