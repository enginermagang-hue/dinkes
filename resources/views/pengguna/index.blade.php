<div
    x-data="tabelAjax('{{ route('pengguna.index') }}')"
    @click.capture="tanganiKlik($event)"
>
    <x-layouts.app :judul="$judul" :subjudul="$deskripsi">
        <x-slot:subjudulHalaman>{{ $deskripsi }}</x-slot:subjudulHalaman>

        <x-slot:aksi>
            @bolehAksi('audit.lihat')
                <a href="{{ route('audit.index') }}" class="btn btn-outline btn-sm btn-normal">
                    <i class="ri-history-line icon-sm" aria-hidden="true"></i>
                    Audit log
                </a>
            @endbolehAksi

            @bolehAksi('pengguna.kelola')
                <a href="{{ route('pengguna.whitelist') }}" class="btn btn-outline btn-sm btn-normal">
                    <i class="ri-google-line icon-sm" aria-hidden="true"></i>
                    Whitelist
                </a>
                <a href="{{ route('pengguna.create') }}" class="btn btn-primary btn-sm">
                    <i class="ri-add-line icon-sm" aria-hidden="true"></i>
                    Tambah pengguna
                </a>
            @endbolehAksi
        </x-slot:aksi>

        @if ($errors->any())
            <x-alert jenis="danger">{{ $errors->first() }}</x-alert>
        @endif

        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
            <x-kpi
                label="Total Pengguna"
                :nilai="$total"
                keterangan="Sesuai cakupan fasilitas Anda"
                ikon="ri-team-line"
            />
            <x-kpi
                label="Aktif"
                :nilai="$totalAktif"
                keterangan="Dapat login dan memakai aplikasi"
                warna-nilai="emerald-600"
                ikon="ri-user-follow-line"
            />
            <x-kpi
                label="2FA Aktif"
                :nilai="$totalDuaFaktor"
                keterangan="Wajib untuk administrator dan kepala"
                warna-nilai="brand-600"
                ikon="ri-shield-keyhole-line"
            />
            <x-kpi
                label="Perlu Tindakan"
                :nilai="$totalPerluTindakan"
                keterangan="Nonaktif atau terkunci"
                warna-nilai="rose-600"
                ikon="ri-error-warning-line"
            />
        </div>

        @if ($totalTerkunci > 0)
            <x-alert jenis="warning">
                <p class="font-semibold">{{ $totalTerkunci }} akun terkunci sementara.</p>
                <p class="mt-1 text-sm">
                    Akun terkunci setelah percobaan login gagal berulang. Buka kunci setelah
                    identitas pengguna diverifikasi.
                </p>
                <a
                    href="{{ route('pengguna.index', ['status' => 'terkunci']) }}"
                    class="btn btn-soft-warning btn-xs mt-3"
                >
                    Lihat akun terkunci
                </a>
            </x-alert>
        @endif

        <x-table bingkai padat :baris="$daftar->perPage()">
            <x-slot:toolbar>
                <div class="flex w-full flex-wrap items-center gap-2 sm:w-auto">
                    <x-searchbox placeholder="Cari nama, username, atau email" :value="$cari" />

                    <details class="relative">
                        <summary class="btn btn-outline btn-sm flex cursor-pointer list-none items-center gap-2">
                            <i class="ri-filter-3-line icon-sm" aria-hidden="true"></i>
                            Filter
                            <span
                                class="badge badge-brand"
                                x-cloak
                                x-show="saringAktif > 0"
                                x-text="saringAktif"
                            ></span>
                            <i class="ri-arrow-down-s-line icon-xs chevron text-slate-400" aria-hidden="true"></i>
                        </summary>

                        <div class="card dropdown-panel absolute left-0 z-30 mt-2 w-72 p-3 text-left shadow-lg">
                            <div class="space-y-2">
                                <x-select
                                    name="peran"
                                    label="Peran"
                                    placeholder="Semua peran"
                                    data-saring
                                    :value="$peran"
                                    :options="$peranPilihan"
                                />
                                <x-select
                                    name="status"
                                    label="Status"
                                    placeholder="Semua status"
                                    data-saring
                                    :value="$status"
                                    :options="$statusPilihan"
                                />
                            </div>

                            <div class="mt-2 flex items-center justify-between gap-2">
                                <a href="{{ route('pengguna.index') }}" class="btn btn-ghost btn-sm">Reset</a>
                                <button
                                    type="button"
                                    @click="muat(); $el.closest('details').removeAttribute('open')"
                                    class="btn btn-primary btn-sm"
                                >
                                    Terapkan
                                </button>
                            </div>
                        </div>
                    </details>
                </div>
            </x-slot:toolbar>

            <x-slot:kepala>
                <tr>
                    <th class="table-sticky">Pengguna</th>
                    <th>Peran</th>
                    <th>Fasilitas</th>
                    <th>2FA</th>
                    <th>Login Terakhir</th>
                    <th>Status</th>
                    <th class="num">Aksi</th>
                </tr>
            </x-slot:kepala>

            @include('pengguna._baris')

            <x-slot:kaki>
                <x-pagination :paginator="$daftar" />
            </x-slot:kaki>
        </x-table>

        <div class="grid gap-6 xl:grid-cols-3">
            <x-card judul="Kebijakan Keamanan" deskripsi="Berlaku untuk seluruh akun." class="xl:col-span-2">
                <ul class="space-y-2 text-sm text-slate-600">
                    <li>Kata sandi minimal 12 karakter dengan huruf, angka, dan simbol.</li>
                    <li>Akun terkunci sementara setelah lima percobaan login gagal.</li>
                    <li>2FA wajib untuk Administrator, Kepala Dinas, dan Kepala Bidang.</li>
                    <li>Login Google hanya untuk peran non-administrator yang masuk whitelist.</li>
                    <li>Penonaktifan akun tidak menghapus riwayat audit dan transaksi.</li>
                </ul>
            </x-card>

            <x-card judul="Tautan Cepat">
                <div class="flex flex-col gap-2">
                    <a href="{{ route('pengguna.peran') }}" class="btn btn-outline btn-sm btn-normal">
                        Peran dan hak akses
                    </a>
                    @bolehAksi('pengguna.kelola')
                        <a href="{{ route('pengguna.whitelist') }}" class="btn btn-outline btn-sm btn-normal">
                            Google whitelist
                        </a>
                    @endbolehAksi
                    @bolehAksi('audit.lihat')
                        <a href="{{ route('audit.index') }}" class="btn btn-outline btn-sm btn-normal">
                            Audit log
                        </a>
                    @endbolehAksi
                </div>
            </x-card>
        </div>
    </x-layouts.app>
</div>
