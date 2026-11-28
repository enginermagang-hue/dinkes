<div
    x-data="tabelAjax('{{ route('master.supplier.index') }}')"
    @click.capture="tanganiKlik($event)"
>
    <x-layouts.app judul="Supplier" :subjudul="$deskripsi">
        <x-slot:subjudulHalaman>{{ $deskripsi }}</x-slot:subjudulHalaman>
        <x-slot:aksi>
            @bolehAksi('obat.kelola')
                <button type="button" class="btn btn-primary btn-sm" @click="$dispatch('buka-modal', 'tambah-supplier')">
                    <i class="ri-add-line icon-sm" aria-hidden="true"></i> Tambah supplier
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
            judul-kosong="Belum ada supplier"
            deskripsi-kosong="Tambahkan penyedia obat dan BMHP beserta lead time pengadaan."
        >
            <x-slot:toolbar>
                <x-searchbox placeholder="Cari kode, nama, email, atau kontak" :value="$cari" />
            </x-slot:toolbar>

            <x-slot:kepala>
                <tr>
                    <th class="table-sticky">Kode</th>
                    <th>Nama</th>
                    <th>Kontak</th>
                    <th class="num">Lead time</th>
                    <th class="num">Harga</th>
                    <th>Status</th>
                    <th class="num">Aksi</th>
                </tr>
            </x-slot:kepala>

            @include('master.supplier._baris')

            <x-slot:kaki>
                <x-pagination :paginator="$daftar" />
            </x-slot:kaki>
        </x-table>

        @bolehAksi('obat.kelola')
        <x-modal nama="tambah-supplier" judul="Tambah supplier" ukuran="lg">
            <form
                method="POST"
                action="{{ route('master.supplier.store') }}"
                data-modal="tambah-supplier"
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
                    <x-field name="nama" label="Nama" maxlength="150" wajib />
                    <x-field name="npwp" label="NPWP" maxlength="30" />
                    <x-field name="telepon" label="Telepon" maxlength="30" />
                    <x-field name="email" label="Email" type="email" maxlength="100" />
                    <x-field name="kontak_person" label="Kontak person" maxlength="100" />
                    <x-field name="lead_time_hari" label="Lead time (hari)" type="number" min="0" max="365" value="7" wajib />
                </div>
                <x-textarea name="alamat" label="Alamat" :baris="2" maxlength="1000" />
                </div>

                <div class="modal-foot">
                    <button type="button" class="btn btn-secondary btn-sm btn-normal" @click="$dispatch('tutup-modal', 'tambah-supplier')">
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
        <x-modal nama="ubah-data" judul="Ubah supplier" ukuran="lg">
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
                    <x-field name="nama" label="Nama" maxlength="150" x-model="formUbah.data.nama" wajib />
                    <x-field name="npwp" label="NPWP" maxlength="30" x-model="formUbah.data.npwp" />
                    <x-field name="telepon" label="Telepon" maxlength="30" x-model="formUbah.data.telepon" />
                    <x-field name="email" label="Email" type="email" maxlength="100" x-model="formUbah.data.email" />
                    <x-field name="kontak_person" label="Kontak person" maxlength="100" x-model="formUbah.data.kontak_person" />
                    <x-field name="lead_time_hari" label="Lead time (hari)" type="number" min="0" max="365" x-model="formUbah.data.lead_time_hari" wajib />
                </div>
                <x-textarea name="alamat" label="Alamat" :baris="2" maxlength="1000" x-model="formUbah.data.alamat" />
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
