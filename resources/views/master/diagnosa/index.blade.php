<div
    x-data="tabelAjax('{{ route('master.diagnosa.index') }}')"
    @click.capture="tanganiKlik($event)"
>
    <x-layouts.app judul="Diagnosa" :subjudul="$deskripsi">
        <x-slot:subjudulHalaman>{{ $deskripsi }}</x-slot:subjudulHalaman>
        <x-slot:aksi>
            @bolehAksi('obat.kelola')
                <button type="button" class="btn btn-primary btn-sm" @click="$dispatch('buka-modal', 'tambah-diagnosa')">
                    <i class="ri-add-line icon-sm" aria-hidden="true"></i> Tambah diagnosa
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
            judul-kosong="Belum ada diagnosa"
            deskripsi-kosong="Tambahkan kode ICD-10 yang dipakai fasilitas."
        >
            <x-slot:toolbar>
                <x-searchbox placeholder="Cari kode, nama, atau kategori" :value="$cari" />
            </x-slot:toolbar>

            <x-slot:kepala>
                <tr>
                    <th class="table-sticky">Kode</th>
                    <th>Nama</th>
                    <th>Kategori</th>
                    <th>Status</th>
                    <th class="num">Aksi</th>
                </tr>
            </x-slot:kepala>

            @include('master.diagnosa._baris')

            <x-slot:kaki>
                <x-pagination :paginator="$daftar" />
            </x-slot:kaki>
        </x-table>

        @bolehAksi('obat.kelola')
        <x-modal nama="tambah-diagnosa" judul="Tambah diagnosa" ukuran="md">
            <form
                method="POST"
                action="{{ route('master.diagnosa.store') }}"
                data-modal="tambah-diagnosa"
                class="flex min-h-0 flex-1 flex-col gap-3"
                x-data="formAjax"
                @submit.prevent="kirim($event)"
            >
                @csrf

                <div x-show="pesanError" x-cloak class="mb-3">
                    <x-alert jenis="danger"><span x-text="pesanError"></span></x-alert>
                </div>

                <div class="modal-scroll">

                <x-field name="kode" label="Kode ICD-10" maxlength="10" wajib />
                <x-field name="nama" label="Nama diagnosa" maxlength="255" wajib />
                <x-field name="kategori" label="Kategori penyakit" maxlength="100" hint="Opsional" />
                </div>

                <div class="modal-foot">
                    <button type="button" class="btn btn-secondary btn-sm btn-normal" @click="$dispatch('tutup-modal', 'tambah-diagnosa')">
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
        <x-modal nama="ubah-data" judul="Ubah diagnosa" ukuran="md">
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

                <x-field name="kode" label="Kode ICD-10" maxlength="10" x-model="formUbah.data.kode" wajib />
                <x-field name="nama" label="Nama diagnosa" maxlength="255" x-model="formUbah.data.nama" wajib />
                <x-field name="kategori" label="Kategori penyakit" maxlength="100" x-model="formUbah.data.kategori" />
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
