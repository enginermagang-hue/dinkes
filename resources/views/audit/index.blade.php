<div
    x-data="tabelAjax('{{ route('audit.index') }}')"
    @click.capture="tanganiKlik($event)"
>
    <x-layouts.app :judul="$judul" :subjudul="$deskripsi">
        <x-slot:subjudulHalaman>{{ $deskripsi }}</x-slot:subjudulHalaman>

        <x-slot:aksi>
            @bolehAksi('laporan.ekspor')
                <a
                    :href="'{{ route('audit.unduh') }}' + window.location.search"
                    class="btn btn-outline btn-sm btn-normal"
                >
                    <i class="ri-download-line icon-sm" aria-hidden="true"></i>
                    Unduh CSV
                </a>
            @endbolehAksi
        </x-slot:aksi>

        <x-alert jenis="brand">
            <p class="font-semibold">Penonaktifan akun tidak menghapus riwayat audit.</p>
            <p class="mt-1 text-sm">
                Setiap perubahan peran, penugasan, dan aksi kritis dicatat lengkap dengan waktu,
                pelaku, dan alamat IP.
            </p>
        </x-alert>

        <x-table bingkai padat :baris="$daftar->perPage()">
            <x-slot:toolbar>
                <div class="flex w-full flex-wrap items-center gap-2 sm:w-auto">
                    <x-searchbox placeholder="Cari pengguna, entitas, atau IP" :value="$cari" />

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

                        <div class="card dropdown-panel absolute left-0 z-30 mt-2 w-80 p-3 text-left shadow-lg">
                            <div class="space-y-2">
                                <x-select
                                    name="pengguna_id"
                                    label="Pengguna"
                                    placeholder="Semua pengguna"
                                    data-saring
                                    :value="$penggunaId"
                                    :options="$penggunaPilihan->mapWithKeys(fn ($pengguna) => [$pengguna->id => $pengguna->username.' · '.$pengguna->name])->all()"
                                />
                                <x-select
                                    name="aksi"
                                    label="Aksi"
                                    placeholder="Semua aksi"
                                    data-saring
                                    :value="$aksi"
                                    :options="$aksiPilihan"
                                />
                                <x-select
                                    name="entitas"
                                    label="Entitas"
                                    placeholder="Semua entitas"
                                    data-saring
                                    :value="$entitas"
                                    :options="$entitasPilihan->mapWithKeys(fn (string $nama) => [$nama => $nama])->all()"
                                />
                            </div>

                            <div class="mt-2 flex items-center justify-between gap-2">
                                <a href="{{ route('audit.index') }}" class="btn btn-ghost btn-sm">Reset</a>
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
                    <th class="table-sticky">Waktu</th>
                    <th>Pengguna</th>
                    <th>Aksi</th>
                    <th>Entitas</th>
                    <th>Ringkasan</th>
                    <th>IP</th>
                </tr>
            </x-slot:kepala>

            @include('audit._baris')

            <x-slot:kaki>
                <x-pagination :paginator="$daftar" />
            </x-slot:kaki>
        </x-table>
    </x-layouts.app>
</div>
