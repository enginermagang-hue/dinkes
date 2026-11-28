@props([
    'paginator',
    'ringkas' => false,
])

@php
    $tautan = $paginator->linkCollection()->values();
    $jumlah = $tautan->count();

    // Elemen pertama selalu "sebelumnya" dan terakhir "berikutnya"; sisanya
    // nomor halaman atau elipsis. Deteksi lewat posisi agar tidak bergantung
    // pada teks label yang bisa berubah mengikuti locale.
    $jenis = function (int $indeks) use ($jumlah): string {
        return match (true) {
            $indeks === 0 => 'sebelumnya',
            $indeks === $jumlah - 1 => 'berikutnya',
            default => 'halaman',
        };
    };
@endphp

@if ($paginator->hasPages())
    <nav class="flex flex-wrap items-center justify-between gap-3" aria-label="Navigasi halaman">
        <p class="text-hint">
            Menampilkan {{ $paginator->firstItem() }}-{{ $paginator->lastItem() }}
            dari {{ $paginator->total() }} data
        </p>

        <div class="flex items-center gap-1">
            @foreach ($tautan as $indeks => $item)
                @php($tipe = $jenis((int) $indeks))
                @php($nonaktif = $item['url'] === null)

                @if ($tipe !== 'halaman')
                    @php($label = $tipe === 'sebelumnya' ? 'Halaman sebelumnya' : 'Halaman berikutnya')
                    @php($ikon = $tipe === 'sebelumnya' ? 'ri-arrow-left-s-line' : 'ri-arrow-right-s-line')

                    @if ($nonaktif)
                        <span class="page-btn page-btn-muted" aria-disabled="true">
                            <i class="{{ $ikon }} icon-sm" aria-hidden="true"></i>
                            <span class="sr-only">{{ $label }}</span>
                        </span>
                    @else
                        <a href="{{ $item['url'] }}" class="page-btn page-btn-outline" aria-label="{{ $label }}">
                            <i class="{{ $ikon }} icon-sm" aria-hidden="true"></i>
                            <span class="sr-only">{{ $label }}</span>
                        </a>
                    @endif
                @elseif ($nonaktif)
                    <span class="page-btn page-btn-muted">{{ $item['label'] }}</span>
                @elseif ($item['active'])
                    <span class="page-btn page-btn-active" aria-current="page">{{ $item['label'] }}</span>
                @else
                    <a href="{{ $item['url'] }}" class="page-btn page-btn-outline">{{ $item['label'] }}</a>
                @endif
            @endforeach
        </div>
    </nav>
@else
    <p class="text-hint">
        Menampilkan {{ $paginator->count() }} data
    </p>
@endif
