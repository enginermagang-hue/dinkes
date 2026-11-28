<x-layouts.app :judul="$judul" :subjudul="$deskripsi">
    <x-slot:subjudulHalaman>{{ $deskripsi }}</x-slot:subjudulHalaman>

    @if ($errors->any())
        <x-alert jenis="danger">{{ $errors->first() }}</x-alert>
    @endif

    <div class="grid items-start gap-6 xl:grid-cols-3">
        <div class="min-w-0 space-y-6 xl:col-span-2">
            <x-card
                judul="Tabel dan Pagination"
                deskripsi="Berlaku untuk seluruh tabel daftar dan skeleton tabel."
            >
                <form method="POST" action="{{ route('pengaturan.update') }}" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <x-field
                        name="tabel_per_halaman"
                        label="Baris per halaman"
                        type="number"
                        :min="$minPerHalaman"
                        :max="$maxPerHalaman"
                        :value="$perHalaman"
                        :hint="'Nilai '.$minPerHalaman.'–'.$maxPerHalaman.'. Default '.$defaultPerHalaman.'.'"
                        wajib
                    />

                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <p class="text-hint">
                            Nilai saat ini: <span class="font-medium">{{ $perHalaman }}</span> baris per halaman.
                        </p>
                        <button type="submit" class="btn btn-primary btn-sm">
                            Simpan pengaturan
                        </button>
                    </div>
                </form>
            </x-card>
        </div>

        <div class="space-y-6">
            <x-card judul="Cakupan">
                <ul class="space-y-2 text-sm text-slate-600">
                    <li>Master Data (8 modul)</li>
                    <li>Manajemen Pengguna</li>
                    <li>Stok dan Mutasi</li>
                    <li>Audit Log</li>
                    <li>Google Whitelist</li>
                    <li>Daftar Peran</li>
                </ul>
            </x-card>

            <x-alert jenis="brand">
                <p class="font-semibold">Satu nilai untuk semua tabel.</p>
                <p class="mt-1 text-sm">
                    Perubahan langsung dipakai pada pemuatan tabel berikutnya, termasuk jumlah
                    baris skeleton saat pencarian AJAX.
                </p>
            </x-alert>
        </div>
    </div>
</x-layouts.app>
