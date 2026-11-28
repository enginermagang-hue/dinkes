@props([
    'name',
    'label' => null,
    'options' => [],
    'value' => null,
    'hint' => null,
    'wajib' => false,
])

@php
    $terpilih = old($name, $value);
    $punyaError = isset($errors) && $errors->has($name);
    $pesanError = isset($errors) ? $errors->first($name) : null;
@endphp

<fieldset {{ $attributes->only('class')->class(['w-full']) }}>
    @if ($label !== null)
        <legend class="field-label mb-2">
            {{ $label }}
            @if ($wajib)
                <span class="text-rose-600" aria-hidden="true">*</span>
            @endif
        </legend>
    @endif

    <div class="flex flex-wrap gap-4">
        @foreach ($options as $nilai => $teks)
            <label class="check radio" for="radio-{{ str_replace(['[', ']', '.'], '-', $name) }}-{{ $nilai }}">
                <input
                    id="radio-{{ str_replace(['[', ']', '.'], '-', $name) }}-{{ $nilai }}"
                    name="{{ $name }}"
                    type="radio"
                    value="{{ $nilai }}"
                    @checked((string) $terpilih === (string) $nilai)
                    @if ($wajib) required @endif
                />
                <span class="check-box"></span>
                <span>{{ $teks }}</span>
            </label>
        @endforeach
    </div>

    @if ($punyaError)
        <p class="field-error-text">{{ $pesanError }}</p>
    @elseif ($hint !== null)
        <p class="field-help">{{ $hint }}</p>
    @endif
</fieldset>
