@if ($batchKedaluwarsa->isEmpty())
    <x-empty-state
        judul="Tidak ada batch mendekati kedaluwarsa"
        deskripsi="Ambang pantau 180 hari ke depan pada lokasi yang Anda akses."
        ikon="ri-calendar-check-line"
    />
@else
    <ul class="space-y-3 text-sm">
        @foreach ($batchKedaluwarsa as $batch)
            <li class="flex items-center justify-between gap-3 rounded-lg border border-slate-200 p-3">
                <div class="min-w-0">
                    <p class="truncate font-medium">
                        {{ $batch->stok?->obat?->nama_generik ?? 'Obat tidak ditemukan' }}
                    </p>
                    <p class="text-hint">
                        {{ $batch->nomor_batch }}
                        &middot; {{ number_format($batch->jumlah, 0, ',', '.') }}
                        {{ $batch->stok?->obat?->satuan?->nama }}
                        &middot; {{ $batch->tanggal_expired?->format('d M Y') }}
                    </p>
                    <p class="text-hint">{{ $batch->stok?->lokasiPenyimpanan?->nama }}</p>
                </div>

                <div class="flex shrink-0 flex-col items-end gap-1">
                    <x-badge :jenis="$batch->jenisKedaluwarsa()">{{ $batch->labelKedaluwarsa() }}</x-badge>
                    <span class="text-xs text-slate-500">{{ $batch->sisaHari() }} hari</span>
                </div>
            </li>
        @endforeach
    </ul>
@endif
