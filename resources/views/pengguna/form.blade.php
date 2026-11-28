<x-layouts.app :judul="$judul" :subjudul="$deskripsi">
    <x-slot:subjudulHalaman>{{ $deskripsi }}</x-slot:subjudulHalaman>

    @php
        $hintSandi = $pengguna !== null
            ? 'Kosongkan bila tidak diubah. Minimal 12 karakter.'
            : 'Minimal 12 karakter dengan huruf, angka, dan simbol.';
    @endphp

    <x-slot:aksi>
        <a
            href="{{ $pengguna !== null ? route('pengguna.show', $pengguna) : route('pengguna.index') }}"
            class="btn btn-secondary btn-sm btn-normal"
        >
            Batal
        </a>
    </x-slot:aksi>

    @if ($errors->any())
        <x-alert jenis="danger">{{ $errors->first() }}</x-alert>
    @endif

    <form method="POST" action="{{ $aksi }}" class="grid items-start gap-6 xl:grid-cols-3">
        @csrf

        @if ($metode !== 'POST')
            @method($metode)
        @endif

        <div class="min-w-0 space-y-6 xl:col-span-2">
            <x-card judul="Identitas" deskripsi="Data akun yang dipakai untuk login dan komunikasi.">
                <div class="grid gap-3 md:grid-cols-2">
                    <x-field name="name" label="Nama lengkap" maxlength="150" :value="$pengguna?->name" wajib />
                    <x-field
                        name="username"
                        label="Username"
                        maxlength="50"
                        :value="$pengguna?->username"
                        hint="Huruf, angka, titik, garis bawah, atau tanda hubung."
                        wajib
                    />
                    <x-field
                        name="email"
                        label="Email"
                        type="email"
                        maxlength="150"
                        :value="$pengguna?->email"
                        wajib
                    />

                    <div class="md:col-span-2 grid gap-3 md:grid-cols-2">
                        <x-field
                            name="password"
                            label="{{ $pengguna !== null ? 'Kata sandi baru' : 'Kata sandi' }}"
                            type="password"
                            :hint="$hintSandi"
                            :wajib="$pengguna === null"
                        />
                        <x-field
                            name="password_confirmation"
                            label="Ulangi kata sandi"
                            type="password"
                            :wajib="$pengguna === null"
                        />
                    </div>
                </div>
            </x-card>

            <x-card
                judul="Peran dan Akses"
                deskripsi="Hak akses mengikuti peran; cakupan data mengikuti fasilitas."
            >
                <div class="grid gap-2 sm:grid-cols-2">
                    @foreach ($daftarPeran as $kode => $label)
                        <x-checkbox
                            id="peran-{{ $kode }}"
                            name="peran[]"
                            :value="$kode"
                            :label="$label"
                            :keterangan="$cakupanPeran[$kode] ?? null"
                            :checked="in_array($kode, (array) old('peran', $peranTerpilih), true)"
                        />
                    @endforeach
                </div>
            </x-card>

            <x-card
                judul="Penugasan Fasilitas"
                deskripsi="Fasilitas utama menjadi cakupan default; penugasan tambahan menambah akses."
            >
                <x-select
                    name="fasilitas_utama_id"
                    label="Fasilitas utama"
                    placeholder="Tanpa fasilitas utama"
                    :value="$pengguna?->fasilitas_utama_id"
                    :options="$daftarFasilitas->pluck('nama', 'id')->all()"
                />

                <p class="field-label mb-2 mt-4">Penugasan tambahan</p>
                <div class="grid gap-2 sm:grid-cols-2">
                    @foreach ($daftarFasilitas as $fasilitas)
                        <x-checkbox
                            id="fasilitas-{{ $fasilitas->id }}"
                            name="fasilitas[]"
                            :value="$fasilitas->id"
                            :label="$fasilitas->nama"
                            :checked="in_array($fasilitas->id, array_map('intval', (array) old('fasilitas', $fasilitasTerpilih)))"
                        />
                    @endforeach
                </div>
            </x-card>
        </div>

        <div class="space-y-6">
            <x-card judul="Status Akun">
                <x-select
                    name="status"
                    label="Status"
                    :value="$pengguna?->status ?? 'aktif'"
                    :options="$statusPilihan"
                    wajib
                />
                <p class="field-help mt-2">
                    Akun nonaktif dan terkunci tidak dapat login, tetapi riwayat audit dan
                    transaksinya tetap tersimpan.
                </p>
            </x-card>

            <x-card judul="Peran Wajib 2FA">
                <ul class="space-y-1 text-sm text-slate-600">
                    <li>Administrator Dinas</li>
                    <li>Kepala Dinas</li>
                    <li>Kepala Bidang Farmasi</li>
                </ul>
                <p class="field-help mt-2">
                    Pengguna dengan peran tersebut diarahkan ke aktivasi TOTP setelah login.
                </p>
            </x-card>

            <div class="flex flex-col gap-2">
                <button type="submit" class="btn btn-primary btn-sm">
                    {{ $pengguna !== null ? 'Simpan perubahan' : 'Simpan pengguna' }}
                </button>
                <a
                    href="{{ $pengguna !== null ? route('pengguna.show', $pengguna) : route('pengguna.index') }}"
                    class="btn btn-outline btn-sm btn-normal"
                >
                    Batal
                </a>
            </div>
        </div>
    </form>
</x-layouts.app>
