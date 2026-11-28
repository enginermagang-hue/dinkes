@props([
    'kolom' => 1,
    'baris' => 10,
    'padat' => false,
])

@php
    $jumlahKolom = max(1, (int) $kolom);
    $jumlahBaris = max(1, (int) $baris);
    $lebar = ['w-2/3', 'w-full', 'w-1/2', 'w-3/4', 'w-2/5', 'w-5/6', 'w-1/3', 'w-4/5'];
    $kelasTabel = trim('table table-head '.($padat ? 'table-compact' : ''));
@endphp

<div
    {{ $attributes->class(['table-skeleton']) }}
    data-skeleton-kolom="{{ $jumlahKolom }}"
    data-skeleton-baris="{{ $jumlahBaris }}"
    aria-hidden="true"
>
    <table class="{{ $kelasTabel }}">
        <thead>
            <tr>
                @for ($c = 0; $c < $jumlahKolom; $c++)
                    <th><span class="skeleton block h-2.5 w-12"></span></th>
                @endfor
            </tr>
        </thead>
        <tbody class="table-rows">
            @for ($r = 0; $r < $jumlahBaris; $r++)
                <tr>
                    @for ($c = 0; $c < $jumlahKolom; $c++)
                        <td>
                            <span class="skeleton block h-3 {{ $lebar[$c % count($lebar)] }}"></span>
                        </td>
                    @endfor
                </tr>
            @endfor
        </tbody>
    </table>
</div>
