<div
    x-data="tabelAjax('{{ route('master.fasilitas.index') }}')"
    @click.capture="tanganiKlik($event)"
>
    <x-layouts.app judul="Fasilitas" :subjudul="$deskripsi">
        <x-slot:subjudulHalaman>{{ $deskripsi }}</x-slot:subjudulHalaman>
        <x-slot:aksi>
            @bolehAksi('obat.kelola')
                <button type="button" class="btn btn-primary btn-sm" @click="$dispatch('buka-modal', 'tambah-fasilitas')">
                    <i class="ri-add-line icon-sm" aria-hidden="true"></i> Tambah fasilitas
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
            judul-kosong="Belum ada fasilitas"
            deskripsi-kosong="Tambahkan Dinas, RSUD, Puskesmas, dan Pustu."
        >
            <x-slot:toolbar>
                <x-searchbox placeholder="Cari kode atau nama fasilitas" :value="$cari" />
            </x-slot:toolbar>

            <x-slot:kepala>
                <tr>
                    <th class="table-sticky">Kode</th>
                    <th>Nama</th>
                    <th>Jenis</th>
                    <th>Induk</th>
                    <th>Status</th>
                    <th class="num">Aksi</th>
                </tr>
            </x-slot:kepala>

            @include('master.fasilitas._baris')

            <x-slot:kaki>
                <x-pagination :paginator="$daftar" />
            </x-slot:kaki>
        </x-table>

        @bolehAksi('obat.kelola')
        <x-modal nama="tambah-fasilitas" judul="Tambah fasilitas" ukuran="md">
            <form
                method="POST"
                action="{{ route('master.fasilitas.store') }}"
                data-modal="tambah-fasilitas"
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
                    <x-select
                        name="jenis"
                        label="Jenis"
                        placeholder="Pilih jenis"
                        wajib
                        :options="array_combine($jenis, $jenis)"
                    />
                    <x-select
                        name="parent_id"
                        label="Fasilitas induk"
                        placeholder="Tanpa induk"
                        hint="Wajib diisi untuk jenis Pustu."
                        :options="$induk->pluck('nama', 'id')->all()"
                    />
                    <x-field name="kepala_nama" label="Nama kepala fasilitas" maxlength="100" />
                    <x-field name="telepon" label="Telepon" maxlength="30" />
                    <x-field name="email" label="Email" type="email" maxlength="100" />
                </div>
                <x-textarea name="alamat" label="Alamat" :baris="2" maxlength="2000" />
                </div>

                <div class="modal-foot">
                    <button type="button" class="btn btn-secondary btn-sm btn-normal" @click="$dispatch('tutup-modal', 'tambah-fasilitas')">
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
        <x-modal nama="ubah-data" judul="Ubah fasilitas" ukuran="md">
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
                    <x-select
                        name="jenis"
                        label="Jenis"
                        placeholder="Pilih jenis"
                        wajib
                        x-model="formUbah.data.jenis"
                        :options="array_combine($jenis, $jenis)"
                    />
                    <x-select
                        name="parent_id"
                        label="Fasilitas induk"
                        placeholder="Tanpa induk"
                        hint="Wajib diisi untuk jenis Pustu."
                        x-model="formUbah.data.parent_id"
                        :options="$induk->pluck('nama', 'id')->all()"
                    />
                    <x-field name="kepala_nama" label="Nama kepala fasilitas" maxlength="100" x-model="formUbah.data.kepala_nama" />
                    <x-field name="telepon" label="Telepon" maxlength="30" x-model="formUbah.data.telepon" />
                    <x-field name="email" label="Email" type="email" maxlength="100" x-model="formUbah.data.email" />
                </div>
                <x-textarea name="alamat" label="Alamat" :baris="2" maxlength="2000" x-model="formUbah.data.alamat" />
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
