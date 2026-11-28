<div
    x-data="tabelAjax('{{ route('master.obat.index') }}')"
    @click.capture="tanganiKlik($event)"
>
    <x-layouts.app judul="Obat dan BMHP" :subjudul="$deskripsi">
        <x-slot:subjudulHalaman>{{ $deskripsi }}</x-slot:subjudulHalaman>
        <x-slot:aksi>
            @bolehAksi('obat.kelola')
                <button type="button" class="btn btn-primary btn-sm" @click="$dispatch('buka-modal', 'tambah-obat')">
                    <i class="ri-add-line icon-sm" aria-hidden="true"></i> Tambah obat
                </button>
            @endbolehAksi
        </x-slot:aksi>
        @if ($errors->any())
            <x-alert jenis="danger">{{ $errors->first() }}</x-alert>
        @endif

        <x-table
            bingkai
            padat
            :baris="$daftar->perPage()"
            :kosong="$daftar->isEmpty()"
            judul-kosong="Belum ada obat"
            deskripsi-kosong="Tambahkan item obat dan BMHP beserta NIE dan satuannya."
        >
            <x-slot:toolbar>
                <div class="flex w-full flex-wrap items-center gap-2 sm:w-auto">
                    <x-searchbox placeholder="Cari kode, nama generik, atau merek" :value="$cari" />

                    <details class="relative">
                        <summary class="btn btn-outline btn-sm flex cursor-pointer list-none items-center gap-2">
                            <i class="ri-filter-3-line icon-sm" aria-hidden="true"></i>
                            Filter
                            <span class="badge badge-brand" x-cloak x-show="saringAktif > 0" x-text="saringAktif"></span>
                            <i class="ri-arrow-down-s-line icon-xs chevron text-slate-400" aria-hidden="true"></i>
                        </summary>
                        <div class="card dropdown-panel absolute left-0 z-30 mt-2 w-72 p-3 text-left shadow-lg">
                            <div class="space-y-2">
                                <x-select
                                    name="golongan"
                                    label="Golongan"
                                    placeholder="Semua golongan"
                                    data-saring
                                    :value="$saring['golongan']"
                                    :options="array_combine($golongan, $golongan)"
                                />
                                <x-select
                                    name="kategori_obat_id"
                                    label="Kategori"
                                    placeholder="Semua kategori"
                                    data-saring
                                    :value="$saring['kategori_obat_id']"
                                    :options="$kategori->pluck('nama', 'id')->all()"
                                />
                                <x-select
                                    name="satuan_id"
                                    label="Satuan"
                                    placeholder="Semua satuan"
                                    data-saring
                                    :value="$saring['satuan_id']"
                                    :options="$satuan->pluck('nama', 'id')->all()"
                                />
                                <x-select
                                    name="status"
                                    label="Status"
                                    placeholder="Semua status"
                                    data-saring
                                    :value="$saring['status']"
                                    :options="['aktif' => 'Aktif', 'nonaktif' => 'Nonaktif']"
                                />
                            </div>
                            <div class="mt-2 flex items-center justify-between gap-2">
                                <a href="{{ route('master.obat.index') }}" class="btn btn-ghost btn-sm">Reset</a>
                                <button type="button" @click="muat(); $el.closest('details').removeAttribute('open')" class="btn btn-primary btn-sm">Terapkan</button>
                            </div>
                        </div>
                    </details>
                </div>
            </x-slot:toolbar>

            <x-slot:kepala>
                <tr>
                    <th class="table-sticky">Kode</th>
                    <th>Nama</th>
                    <th>Kategori</th>
                    <th>Satuan</th>
                    <th>Golongan</th>
                    <th class="num">Harga</th>
                    <th>Status</th>
                    <th class="num">Aksi</th>
                </tr>
            </x-slot:kepala>

            @include('master.obat._baris')

            <x-slot:kaki>
                <x-pagination :paginator="$daftar" />
            </x-slot:kaki>
        </x-table>

        @bolehAksi('obat.kelola')
        <x-modal nama="tambah-obat" judul="Tambah obat" ukuran="lg">
            <form
                method="POST"
                action="{{ route('master.obat.store') }}"
                data-modal="tambah-obat"
                class="flex min-h-0 flex-1 flex-col gap-3"
                x-data="formAjax"
                @submit.prevent="kirim($event)"
            >
                @csrf

                <div x-show="pesanError" x-cloak class="mb-3">
                    <x-alert jenis="danger"><span x-text="pesanError"></span></x-alert>
                </div>

                <div class="modal-scroll">

                <div class="grid gap-3 md:grid-cols-2">
                    <x-field name="kode" label="Kode" maxlength="30" wajib />
                    <x-field name="nama_generik" label="Nama generik" maxlength="150" wajib />
                    <x-field name="nama_merek" label="Nama merek" maxlength="150" />
                    <x-field name="bentuk_sediaan" label="Bentuk sediaan" maxlength="50" wajib />
                    <x-select
                        name="kategori_obat_id"
                        label="Kategori"
                        placeholder="Tanpa kategori"
                        :options="$kategori->pluck('nama', 'id')->all()"
                    />
                    <x-select
                        name="satuan_id"
                        label="Satuan"
                        placeholder="Pilih satuan"
                        wajib
                        :options="$satuan->pluck('nama', 'id')->all()"
                    />
                    <x-select
                        name="golongan"
                        label="Golongan"
                        placeholder="Pilih golongan"
                        wajib
                        :options="array_combine($golongan, $golongan)"
                    />
                    <x-field name="kekuatan" label="Kekuatan" maxlength="50" />
                    <x-field name="nomor_izin_edar" label="Nomor izin edar" maxlength="50" />
                    <x-field name="lead_time_hari" label="Lead time (hari)" type="number" min="0" max="365" value="7" wajib />
                    <x-field name="konversi_kemasan" label="Konversi kemasan" type="number" min="1" value="1" />
                    <x-field name="satuan_kemasan" label="Satuan kemasan" maxlength="30" />
                    <x-field name="kondisi_simpan" label="Kondisi simpan" maxlength="50" />
                </div>
                </div>

                <div class="modal-foot">
                    <button type="button" class="btn btn-secondary btn-sm btn-normal" @click="$dispatch('tutup-modal', 'tambah-obat')">
                        Batal
                    </button>
                    <button type="submit" class="btn btn-primary btn-sm" :disabled="memproses">
                        <span x-show="memproses" x-cloak class="spinner spinner-sm"></span>
                        <span x-text="memproses ? 'Menyimpan...' : 'Simpan'">Simpan</span>
                    </button>
                </div>
            </form>
        </x-modal>
        @endbolehAksi

        @bolehAksi('obat.kelola')
        <x-modal nama="ubah-data" judul="Ubah obat" ukuran="lg">
            <form
                method="POST"
                :action="formUbah.url"
                data-modal="ubah-data"
                class="flex min-h-0 flex-1 flex-col gap-3"
                x-data="formAjax"
                @submit.prevent="kirim($event)"
            >
                @csrf
                @method('PUT')

                <div x-show="pesanError" x-cloak class="mb-3">
                    <x-alert jenis="danger"><span x-text="pesanError"></span></x-alert>
                </div>

                <div class="modal-scroll">

                <div class="grid gap-3 md:grid-cols-2">
                    <x-field name="kode" label="Kode" maxlength="30" x-model="formUbah.data.kode" wajib />
                    <x-field name="nama_generik" label="Nama generik" maxlength="150" x-model="formUbah.data.nama_generik" wajib />
                    <x-field name="nama_merek" label="Nama merek" maxlength="150" x-model="formUbah.data.nama_merek" />
                    <x-field name="bentuk_sediaan" label="Bentuk sediaan" maxlength="50" x-model="formUbah.data.bentuk_sediaan" wajib />
                    <x-select
                        name="kategori_obat_id"
                        label="Kategori"
                        placeholder="Tanpa kategori"
                        x-model="formUbah.data.kategori_obat_id"
                        :options="$kategori->pluck('nama', 'id')->all()"
                    />
                    <x-select
                        name="satuan_id"
                        label="Satuan"
                        placeholder="Pilih satuan"
                        wajib
                        x-model="formUbah.data.satuan_id"
                        :options="$satuan->pluck('nama', 'id')->all()"
                    />
                    <x-select
                        name="golongan"
                        label="Golongan"
                        placeholder="Pilih golongan"
                        wajib
                        x-model="formUbah.data.golongan"
                        :options="array_combine($golongan, $golongan)"
                    />
                    <x-field name="kekuatan" label="Kekuatan" maxlength="50" x-model="formUbah.data.kekuatan" />
                    <x-field name="nomor_izin_edar" label="Nomor izin edar" maxlength="50" x-model="formUbah.data.nomor_izin_edar" />
                    <x-field name="lead_time_hari" label="Lead time (hari)" type="number" min="0" max="365" x-model="formUbah.data.lead_time_hari" wajib />
                    <x-field name="konversi_kemasan" label="Konversi kemasan" type="number" min="1" x-model="formUbah.data.konversi_kemasan" />
                    <x-field name="satuan_kemasan" label="Satuan kemasan" maxlength="30" x-model="formUbah.data.satuan_kemasan" />
                    <x-field name="kondisi_simpan" label="Kondisi simpan" maxlength="50" x-model="formUbah.data.kondisi_simpan" />
                </div>
                </div>

                <div class="modal-foot">
                    <button type="button" class="btn btn-secondary btn-sm btn-normal" @click="$dispatch('tutup-modal', 'ubah-data')">
                        Batal
                    </button>
                    <button type="submit" class="btn btn-primary btn-sm" :disabled="memproses">
                        <span x-show="memproses" x-cloak class="spinner spinner-sm"></span>
                        <span x-text="memproses ? 'Menyimpan...' : 'Perbarui'">Perbarui</span>
                    </button>
                </div>
            </form>
        </x-modal>
        @endbolehAksi
    </x-layouts.app>
</div>
