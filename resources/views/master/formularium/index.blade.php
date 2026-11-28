<div
    x-data="tabelAjax('{{ route('master.formularium.index') }}')"
    @click.capture="tanganiKlik($event)"
>
    <x-layouts.app judul="Formularium" :subjudul="$deskripsi">
        <x-slot:subjudulHalaman>{{ $deskripsi }}</x-slot:subjudulHalaman>
        <x-slot:aksi>
            @bolehAksi('obat.kelola')
                <button type="button" class="btn btn-primary btn-sm" @click="$dispatch('buka-modal', 'tambah-formularium')">
                    <i class="ri-add-line icon-sm" aria-hidden="true"></i> Tambah formularium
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
            judul-kosong="Belum ada formularium"
            deskripsi-kosong="Tambahkan formularium daerah per jenis fasilitas."
        >
            <x-slot:toolbar>
                <x-searchbox placeholder="Cari nama formularium" :value="$cari" />
            </x-slot:toolbar>

            <x-slot:kepala>
                <tr>
                    <th class="table-sticky">Nama</th>
                    <th>Jenis fasilitas</th>
                    <th>Berlaku</th>
                    <th class="num">Item</th>
                    <th>Status</th>
                    <th class="num">Aksi</th>
                </tr>
            </x-slot:kepala>

            @include('master.formularium._baris')

            <x-slot:kaki>
                <x-pagination :paginator="$daftar" />
            </x-slot:kaki>
        </x-table>

        @bolehAksi('obat.kelola')
        <x-modal nama="tambah-formularium" judul="Tambah formularium" ukuran="md">
            <form
                method="POST"
                action="{{ route('master.formularium.store') }}"
                data-modal="tambah-formularium"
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
                    <x-field name="nama" label="Nama" maxlength="100" wajib />
                    <x-select
                        name="jenis_fasilitas"
                        label="Jenis fasilitas"
                        placeholder="Pilih jenis"
                        wajib
                        :options="array_combine($jenisFasilitas, $jenisFasilitas)"
                    />
                    <x-field name="berlaku_mulai" label="Berlaku mulai" type="date" wajib />
                    <x-field name="berlaku_sampai" label="Berlaku sampai" type="date" />
                </div>
                </div>

                <div class="modal-foot">
                    <button type="button" class="btn btn-secondary btn-sm btn-normal" @click="$dispatch('tutup-modal', 'tambah-formularium')">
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
        <x-modal nama="ubah-data" judul="Ubah formularium" ukuran="md">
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
                    <x-field name="nama" label="Nama" maxlength="100" x-model="formUbah.data.nama" wajib />
                    <x-select
                        name="jenis_fasilitas"
                        label="Jenis fasilitas"
                        placeholder="Pilih jenis"
                        wajib
                        x-model="formUbah.data.jenis_fasilitas"
                        :options="array_combine($jenisFasilitas, $jenisFasilitas)"
                    />
                    <x-field name="berlaku_mulai" label="Berlaku mulai" type="date" x-model="formUbah.data.berlaku_mulai" wajib />
                    <x-field name="berlaku_sampai" label="Berlaku sampai" type="date" x-model="formUbah.data.berlaku_sampai" />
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
