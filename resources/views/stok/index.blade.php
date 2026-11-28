<div
    x-data="tabelAjax('{{ route('stok.index') }}')"
    @click.capture="tanganiKlik($event)"
>
    <x-layouts.app :judul="$judul" :subjudul="$deskripsi">
        <x-slot:subjudulHalaman>{{ $deskripsi }}</x-slot:subjudulHalaman>

        <x-table bingkai padat :baris="$daftar->perPage()">
            <x-slot:toolbar>
                <div class="flex w-full flex-wrap items-center gap-2 sm:w-auto">
                    <x-searchbox placeholder="Cari kode atau nama obat" :value="$cari" />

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
                                    name="lokasi_penyimpanan_id"
                                    label="Lokasi"
                                    placeholder="Semua lokasi"
                                    data-saring
                                    :value="$lokasiId"
                                    :options="$opsiLokasi"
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
                                <a href="{{ route('stok.index') }}" class="btn btn-ghost btn-sm">Reset</a>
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
                    <th class="table-sticky">Kode</th>
                    <th>Nama Obat</th>
                    <th class="num">Saldo</th>
                    <th class="num">Min</th>
                    <th class="num">ROP</th>
                    <th>Status</th>
                    <th>Batch Terdekat</th>
                    <th class="num">Aksi</th>
                </tr>
            </x-slot:kepala>

            @include('stok._baris')

            <x-slot:kaki>
                <x-pagination :paginator="$daftar" />
            </x-slot:kaki>
        </x-table>

        <div
            x-data="stokHalaman"
            data-kartu-url="{{ $terpilih !== null ? route('stok.kartu', $terpilih) : '' }}"
            @pilih-stok.window="muatKartu($event.detail.url)"
            @buka-mutasi.window="siapkanMutasi($event.detail)"
            @data-berubah.window="muatUlangKartu()"
        >
            <div class="grid gap-6 xl:grid-cols-2">
                <div>
                    <div x-show="memuatKartu" x-cloak class="card card-body">
                        <x-skeleton :baris="4" />
                    </div>

                    <div x-ref="kartu" :class="memuatKartu ? 'opacity-50' : ''">
                        @include('stok._kartu')
                    </div>
                </div>

                <x-card judul="Batch Mendekati Kedaluwarsa" deskripsi="Pantauan 180 hari ke depan.">
                    @include('stok._batch')
                </x-card>
            </div>

            @bolehAksi('stok.mutasi')
            <x-modal
                nama="mutasi-stok"
                judul="Mutasi stok manual"
                deskripsi="Setiap perubahan saldo tercatat pada buku besar dan audit log."
            >
                <form
                    method="POST"
                    action="{{ route('api.stok.mutasi') }}"
                    data-modal="mutasi-stok"
                    class="flex min-h-0 flex-1 flex-col gap-3"
                    x-data="formAjax"
                    @submit.prevent="kirim($event)"
                >
                    @csrf

                    <input type="hidden" name="lokasi_penyimpanan_id" x-model="formMutasi.lokasi" />
                    <input type="hidden" name="obat_id" x-model="formMutasi.obat" />

                    <div x-show="pesanError" x-cloak class="mb-3">
                        <x-alert jenis="danger"><span x-text="pesanError"></span></x-alert>
                    </div>

                    <div class="modal-scroll">
                        <div class="rounded-lg bg-slate-50 p-3 text-sm">
                            <p class="font-medium" x-text="formMutasi.nama"></p>
                            <p class="text-hint">
                                Saldo saat ini:
                                <span x-text="Number(formMutasi.saldo).toLocaleString('id-ID')"></span>
                                <span x-text="formMutasi.satuan"></span>
                            </p>
                        </div>

                        <div class="mt-3 grid gap-3">
                            <x-select
                                name="jenis"
                                label="Jenis mutasi"
                                wajib
                                x-model="formMutasi.jenis"
                                :options="[
                                    'masuk' => 'Masuk (koreksi tambah)',
                                    'keluar' => 'Keluar (koreksi kurang)',
                                    'penyesuaian' => 'Penyesuaian saldo',
                                ]"
                            />

                            <div x-show="formMutasi.jenis !== 'penyesuaian'">
                                <x-field
                                    name="jumlah"
                                    label="Jumlah"
                                    type="number"
                                    min="1"
                                    x-model="formMutasi.jumlah"
                                    x-bind:required="formMutasi.jenis !== 'penyesuaian'"
                                />
                            </div>

                            <div x-show="formMutasi.jenis === 'penyesuaian'" x-cloak>
                                <x-field
                                    name="saldo_baru"
                                    label="Saldo baru"
                                    type="number"
                                    min="0"
                                    x-model="formMutasi.saldo_baru"
                                    x-bind:required="formMutasi.jenis === 'penyesuaian'"
                                />
                            </div>

                            <x-field
                                name="keterangan"
                                label="Keterangan"
                                maxlength="500"
                                x-model="formMutasi.keterangan"
                                hint="Contoh: koreksi hasil hitung fisik."
                            />
                        </div>
                    </div>

                    <div class="modal-foot">
                        <button
                            type="button"
                            class="btn btn-secondary btn-sm btn-normal"
                            @click="$dispatch('tutup-modal', 'mutasi-stok')"
                        >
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
        </div>
    </x-layouts.app>
</div>
