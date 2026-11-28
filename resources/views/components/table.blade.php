@props([
    'judul' => null,
    'deskripsi' => null,
    'padat' => false,
    'longgar' => false,
    'bingkai' => false,
    'kosong' => false,
    'judulKosong' => 'Belum ada data',
    'deskripsiKosong' => null,
    'refBaris' => 'baris',
    'refKaki' => 'paginasi',
    'baris' => null,
    'barisKerangka' => 10,
    'kolom' => null,
])

@php
    $kelasTabel = trim('table table-head '.($padat ? 'table-compact ' : '').($longgar ? 'table-comfy ' : ''));
    $adaKepalaKartu = $bingkai && ($judul !== null || isset($aksi));
    $jumlahKolom = max(1, (int) ($kolom ?? substr_count((string) ($kepala ?? ''), '<th')));
    $jumlahBaris = max(1, (int) ($baris ?? $barisKerangka));
@endphp

@if ($kosong)
    <x-empty-state :judul="$judulKosong" :deskripsi="$deskripsiKosong">
        @isset($aksiKosong)
            <x-slot:aksi>{{ $aksiKosong }}</x-slot:aksi>
        @endisset
    </x-empty-state>
@else
    <div {{ $attributes->class(['card overflow-x-clip overflow-y-visible' => $bingkai]) }}>
        @if ($adaKepalaKartu)
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 px-5 py-3">
                <div>
                    @if ($judul !== null)
                        <h2 class="card-title">{{ $judul }}</h2>
                    @endif
                    @if ($deskripsi !== null)
                        <p class="section-desc mt-0.5">{{ $deskripsi }}</p>
                    @endif
                </div>
                @isset($aksi)
                    <div class="flex flex-wrap items-center gap-2">{{ $aksi }}</div>
                @endisset
            </div>
        @endif

        @isset($toolbar)
            <div class="table-toolbar">{{ $toolbar }}</div>
        @endisset

        <div class="table-wrap">
            <div
                x-cloak
                x-show="typeof memuat !== 'undefined' && memuat"
                aria-hidden="true"
            >
                <x-table-skeleton
                    :kolom="$jumlahKolom"
                    :baris="$jumlahBaris"
                    :padat="$padat"
                />
            </div>

            <table class="{{ $kelasTabel }}" x-show="typeof memuat === 'undefined' || !memuat">
                @isset($kepala)
                    <thead>{{ $kepala }}</thead>
                @endisset

                <tbody class="table-rows" x-ref="{{ $refBaris }}">{{ $slot }}</tbody>
            </table>
        </div>

        @isset($kaki)
            <div class="{{ $bingkai ? 'border-t border-slate-200 px-5 py-3' : 'mt-3' }}" x-ref="{{ $refKaki }}">
                {{ $kaki }}
            </div>
        @endisset
    </div>
@endif
