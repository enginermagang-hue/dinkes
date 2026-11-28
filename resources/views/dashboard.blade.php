<x-layouts.app judul="Dashboard">
    <x-slot:aksi>
        <a href="{{ route('dashboard') }}" class="btn btn-secondary btn-sm btn-normal">
            <i class="ri-refresh-line icon-sm" aria-hidden="true"></i> Muat ulang
        </a>
    </x-slot:aksi>

    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
        <x-kpi
            label="Item stok terpantau"
            :nilai="$jumlahStok"
            keterangan="Pada fasilitas yang Anda akses"
            ikon="ri-box-3-line"
        />
        <x-kpi
            label="Stok menipis"
            :nilai="$jumlahMenipis"
            keterangan="Saldo di bawah batas minimum"
            warna-nilai="amber-600"
            ikon="ri-alert-line"
        />
        <x-kpi
            label="Peringatan dini aktif"
            :nilai="$jumlahPeringatan"
            keterangan="Belum ditindaklanjuti"
            warna-nilai="rose-600"
            ikon="ri-notification-3-line"
        />
        <x-kpi
            label="Fasilitas terlihat"
            :nilai="$jumlahFasilitas"
            keterangan="Sesuai penugasan Anda"
            ikon="ri-building-2-line"
        />
    </div>

    <x-card judul="Mulai dari sini" deskripsi="Fondasi antarmuka sudah siap dipakai ulang.">
        <div class="space-y-2 text-sm text-slate-600">
            <p>Layout, komponen formulir, komponen data, dan notifikasi tersedia.</p>
            <p class="text-hint">
                Modul Stok dan Mutasi, Pengguna, serta Audit Log sudah aktif. Modul
                pengadaan, distribusi, dan perencanaan menyusul menggunakan komponen
                yang sama.
            </p>
        </div>

        <x-slot:kaki>
            <div class="flex flex-wrap gap-2">
                <x-badge jenis="brand">Fondasi siap</x-badge>
                <x-badge jenis="success">310+ test</x-badge>
            </div>
        </x-slot:kaki>
    </x-card>
</x-layouts.app>
