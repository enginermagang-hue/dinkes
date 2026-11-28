<div
    x-data="tabelAjax('{{ route('master.lokasi.index') }}')"
    @click.capture="tanganiKlik($event)"
>
    <x-layouts.app judul="Lokasi Penyimpanan" :subjudul="$deskripsi">
        <x-slot:subjudulHalaman>{{ $deskripsi }}</x-slot:subjudulHalaman>
        <x-slot:aksi>
            @bolehAksi('obat.kelola')
                <button type="button" class="btn btn-primary btn-sm" @click="$dispatch('buka-modal', 'tambah-lokasi')">
                    <i class="ri-add-line icon-sm" aria-hidden="true"></i> Tambah lokasi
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
            judul-kosong="Belum ada lokasi"
            deskripsi-kosong="Tambahkan gudang, ruang obat, dan instalasi farmasi."
        >
            <x-slot:toolbar>
                <x-searchbox placeholder="Cari nama lokasi atau zona" :value="$cari" />
            </x-slot:toolbar>

            <x-slot:kepala>
                <tr>
                    <th class="table-sticky">Nama</th>
                    <th>Fasilitas</th>
                    <th>Jenis</th>
                    <th>Zona</th>
                    <th>Suhu</th>
                    <th>Status</th>
                    <th class="num">Aksi</th>
                </tr>
            </x-slot:kepala>

            @include('master.lokasi._baris')

            <x-slot:kaki>
                <x-pagination :paginator="$daftar" />
            </x-slot:kaki>
        </x-table>

        @bolehAksi('obat.kelola')
        <x-modal nama="tambah-lokasi" judul="Tambah lokasi" ukuran="md">
            <form
                method="POST"
                action="{{ route('master.lokasi.store') }}"
                data-modal="tambah-lokasi"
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
                    <x-field name="nama" label="Nama lokasi" maxlength="100" wajib />
                    <x-select
                        name="fasilitas_id"
                        label="Fasilitas"
                        placeholder="Pilih fasilitas"
                        wajib
                        :options="$fasilitas->pluck('nama', 'id')->all()"
                    />
                    <x-select
                        name="jenis"
                        label="Jenis"
                        placeholder="Pilih jenis"
                        wajib
                        :options="array_combine($jenis, $jenis)"
                    />
                    <x-field name="suhu" label="Suhu" maxlength="50" hint="Mis. 15–25 °C, 2–8 °C." />
                </div>
                <x-field name="zona" label="Zona" maxlength="100" hint="Pisahkan dengan koma, mis. A, B, Cold." />
                </div>

                <div class="modal-foot">
                    <button type="button" class="btn btn-secondary btn-sm btn-normal" @click="$dispatch('tutup-modal', 'tambah-lokasi')">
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
        <x-modal nama="ubah-data" judul="Ubah lokasi" ukuran="md">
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
                    <x-field name="nama" label="Nama lokasi" maxlength="100" x-model="formUbah.data.nama" wajib />
                    <x-select
                        name="fasilitas_id"
                        label="Fasilitas"
                        placeholder="Pilih fasilitas"
                        wajib
                        x-model="formUbah.data.fasilitas_id"
                        :options="$fasilitas->pluck('nama', 'id')->all()"
                    />
                    <x-select
                        name="jenis"
                        label="Jenis"
                        placeholder="Pilih jenis"
                        wajib
                        x-model="formUbah.data.jenis"
                        :options="array_combine($jenis, $jenis)"
                    />
                    <x-field name="suhu" label="Suhu" maxlength="50" hint="Mis. 15–25 °C, 2–8 °C." x-model="formUbah.data.suhu" />
                </div>
                <x-field name="zona" label="Zona" maxlength="100" hint="Pisahkan dengan koma, mis. A, B, Cold." x-model="formUbah.data.zona" />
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
