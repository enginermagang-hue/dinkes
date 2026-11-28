<x-layouts.app :judul="$judul" :subjudul="$deskripsi">
    <x-slot:subjudulHalaman>{{ $deskripsi }}</x-slot:subjudulHalaman>

    <x-slot:aksi>
        <a href="{{ route('pengguna.index') }}" class="btn btn-outline btn-sm btn-normal">
            <i class="ri-arrow-left-line icon-sm" aria-hidden="true"></i>
            Kembali ke pengguna
        </a>
    </x-slot:aksi>

    @php
        $labelIzin = function (string $izin): string {
            $aksi = \Illuminate\Support\Str::after($izin, '.');

            return match ($aksi) {
                'lihat' => 'Lihat',
                'kelola' => 'Kelola',
                'mutasi' => 'Mutasi',
                'ekspor' => 'Ekspor',
                default => ucfirst($aksi),
            };
        };
    @endphp

    <x-table
        bingkai
        padat
        :baris="15"
        judul="Daftar Peran"
        deskripsi="15 peran baku sesuai PRD 8.9.7."
        :kosong="$daftar->isEmpty()"
        judul-kosong="Belum ada peran"
        deskripsi-kosong="Peran baku dimuat melalui PeranSeeder."
    >
        <x-slot:kepala>
            <tr>
                <th class="table-sticky">Peran</th>
                <th>Kode</th>
                <th>Cakupan</th>
                <th class="num">Pengguna</th>
                <th class="num">Izin</th>
                <th class="num">Aksi</th>
            </tr>
        </x-slot:kepala>

        @include('pengguna.peran._baris')
    </x-table>

    <x-card
        id="hak-akses"
        judul="Hak Akses per Modul"
        :deskripsi="'Peran terpilih: '.($labelPeran[$terpilih] ?? $terpilih).'.'"
    >
        <x-slot:aksi>
            <form method="GET" action="{{ route('pengguna.peran') }}" class="flex items-end gap-2">
                <x-select
                    name="peran"
                    label="Pilih peran"
                    :value="$terpilih"
                    :options="$labelPeran"
                />
                <button type="submit" class="btn btn-neutral btn-sm">Tampilkan</button>
            </form>
        </x-slot:aksi>

        <div class="overflow-x-auto">
            <table class="table table-compact">
                <thead>
                    <tr>
                        <th>Modul</th>
                        <th>Izin</th>
                    </tr>
                </thead>
                <tbody class="table-rows">
                    @foreach ($grupIzin as $grup => $daftarIzin)
                        <tr>
                            <td class="font-medium">{{ $grup }}</td>
                            <td>
                                <div class="flex flex-wrap gap-1">
                                    @foreach ($daftarIzin as $namaIzin)
                                        <x-badge :jenis="in_array($namaIzin, $izin, true) ? 'success' : 'neutral'">
                                            {{ $labelIzin($namaIzin) }}
                                        </x-badge>
                                    @endforeach
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <p class="mt-3 text-xs text-slate-500">
            Peran baku dan pemetaan izin dikelola melalui <code>PeranSeeder</code> agar konsisten
            dengan kebijakan otorisasi aplikasi.
        </p>
    </x-card>
</x-layouts.app>
