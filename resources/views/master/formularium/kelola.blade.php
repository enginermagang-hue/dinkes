<x-layouts.app :judul="$judul" :subjudul="$deskripsi">
    <x-slot:subjudulHalaman>{{ $deskripsi }}</x-slot:subjudulHalaman>
    <x-slot:aksi>
        <a href="{{ route('master.formularium.index') }}" class="btn btn-outline btn-sm">
            <i class="ri-arrow-left-line icon-sm" aria-hidden="true"></i> Kembali
        </a>
    </x-slot:aksi>
    @if (session('status'))
        <x-alert jenis="success">{{ session('status') }}</x-alert>
    @endif
    @if ($errors->any())
        <x-alert jenis="danger">{{ $errors->first() }}</x-alert>
    @endif

    <x-table bingkai padat :kosong="$formularium->items->isEmpty()" judul-kosong="Belum ada item" deskripsi-kosong="Tambahkan obat ke formularium ini.">
        <x-slot:kepala>
            <tr>
                <th class="table-sticky">Kode</th>
                <th>Nama obat</th>
                <th>Satuan</th>
                <th>Wajib</th>
                <th class="num">Aksi</th>
            </tr>
        </x-slot:kepala>

        @foreach ($formularium->items as $item)
            <tr class="table-row-hover">
                <td class="table-sticky font-mono text-xs">{{ $item->obat->kode }}</td>
                <td>{{ $item->obat->nama_generik }}</td>
                <td>{{ $item->obat->satuan?->nama ?? '—' }}</td>
                <td>
                    <x-badge :jenis="$item->wajib ? 'warning' : 'neutral'">
                        {{ $item->wajib ? 'Wajib' : 'Pilihan' }}
                    </x-badge>
                </td>
                <td>
                    <div class="flex justify-end gap-1">
                        @bolehAksi('obat.kelola')
                        <form method="POST" action="{{ route('master.formularium.hapus-item', [$formularium, $item]) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-ghost btn-2xs btn-normal">
                                Hapus
                            </button>
                        </form>
                        @endbolehAksi
                    </div>
                </td>
            </tr>
        @endforeach
    </x-table>

    @bolehAksi('obat.kelola')
    <section class="card mt-6">
        <div class="card-header">
            <div>
                <h2 class="card-title">Tambah item</h2>
                <p class="text-hint">Pilih obat aktif yang belum ada di formularium ini.</p>
            </div>
        </div>
        <form method="POST" action="{{ route('master.formularium.tambah-item', $formularium) }}" class="flex flex-wrap items-end gap-3 p-5">
            @csrf
            <div class="w-full sm:w-80">
                <x-select
                    name="obat_id"
                    label="Obat"
                    placeholder="Pilih obat"
                    wajib
                    :options="$obat->mapWithKeys(fn ($o) => [$o->id => $o->kode.' — '.$o->nama_generik])->all()"
                />
            </div>
            <x-checkbox name="wajib" value="1" label="Wajib" />
            <button type="submit" class="btn btn-primary btn-sm">
                <i class="ri-add-line icon-sm" aria-hidden="true"></i> Tambah item
            </button>
        </form>
    </section>
    @endbolehAksi
</x-layouts.app>
