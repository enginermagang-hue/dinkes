<div
    x-data="tabelAjax('{{ route('master.satuan.index') }}')"
    @click.capture="tanganiKlik($event)"
>
    <x-layouts.app judul="Satuan" :subjudul="$deskripsi">
        <x-slot:subjudulHalaman>{{ $deskripsi }}</x-slot:subjudulHalaman>
        <x-slot:aksi>
            @bolehAksi('obat.kelola')
                <button type="button" class="btn btn-primary btn-sm" @click="$dispatch('buka-modal', 'tambah-satuan')">
                    <i class="ri-add-line icon-sm" aria-hidden="true"></i> Tambah satuan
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
            judul-kosong="Belum ada satuan"
            deskripsi-kosong="Tambahkan satuan terkecil seperti Tablet, Botol, atau Ampul."
        >
            <x-slot:toolbar>
                <x-searchbox placeholder="Cari kode atau nama satuan" :value="$cari" />
            </x-slot:toolbar>

            <x-slot:kepala>
                <tr>
                    <th class="table-sticky">Kode</th>
                    <th>Nama</th>
                    <th class="num">Dipakai obat</th>
                    <th>Status</th>
                    <th class="num">Aksi</th>
                </tr>
            </x-slot:kepala>

            @include('master.satuan._baris')

            <x-slot:kaki>
                <x-pagination :paginator="$daftar" />
            </x-slot:kaki>
        </x-table>

        @bolehAksi('obat.kelola')
        <x-modal nama="tambah-satuan" judul="Tambah satuan" ukuran="sm">
            <form
                method="POST"
                action="{{ route('master.satuan.store') }}"
                data-modal="tambah-satuan"
                class="flex min-h-0 flex-1 flex-col gap-3"
                x-data="formAjax"
                @submit.prevent="kirim($event)"
            >
                @csrf

                <div x-show="pesanError" x-cloak class="mb-3">
                    <x-alert jenis="danger"><span x-text="pesanError"></span></x-alert>
                </div>

                <div class="modal-scroll">

                <x-field name="kode" label="Kode" maxlength="20" wajib />
                <x-field name="nama" label="Nama" maxlength="50" wajib />
                </div>

                <div class="modal-foot">
                    <button type="button" class="btn btn-secondary btn-sm btn-normal" @click="$dispatch('tutup-modal', 'tambah-satuan')">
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
        <x-modal nama="ubah-data" judul="Ubah satuan" ukuran="sm">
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

                <x-field name="kode" label="Kode" maxlength="20" x-model="formUbah.data.kode" wajib />
                <x-field name="nama" label="Nama" maxlength="50" x-model="formUbah.data.nama" wajib />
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
