@props([
    'baris' => 3,
    'lebar' => null,
])

<div {{ $attributes->class(['space-y-2']) }} aria-hidden="true">
    @for ($i = 0; $i < (int) $baris; $i++)
        <div class="skeleton h-3 {{ $lebar ?? ($i === (int) $baris - 1 ? 'w-2/3' : 'w-full') }}"></div>
    @endfor
</div>
