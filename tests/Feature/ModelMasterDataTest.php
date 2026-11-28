<?php

namespace Tests\Feature;

use App\Models\Fasilitas;
use App\Models\Formularium;
use App\Models\FormulariumItem;
use App\Models\KategoriObat;
use App\Models\LokasiPenyimpanan;
use App\Models\Obat;
use App\Models\ObatHarga;
use App\Models\PenggunaFasilitas;
use App\Models\Satuan;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModelMasterDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_relasi_obat_ke_kategori_dan_satuan(): void
    {
        $obat = Obat::factory()->create();

        $this->assertInstanceOf(KategoriObat::class, $obat->kategoriObat);
        $this->assertInstanceOf(Satuan::class, $obat->satuan);
    }

    public function test_harga_obat_menyimpan_decimal_dengan_presisi_dua_desimal(): void
    {
        $harga = ObatHarga::factory()->create(['harga' => 12345.67]);

        $this->assertSame('12345.67', $harga->fresh()->harga);
    }

    public function test_harga_obat_berelasi_ke_supplier_dan_satuan(): void
    {
        $harga = ObatHarga::factory()->kontrak()->create();

        $this->assertInstanceOf(Supplier::class, $harga->supplier);
        $this->assertInstanceOf(Satuan::class, $harga->satuan);
        $this->assertSame(ObatHarga::SUMBER_KONTRAK, $harga->sumber);
    }

    public function test_fasilitas_mendukung_relasi_induk_anak(): void
    {
        $induk = Fasilitas::factory()->create();
        $anak = Fasilitas::factory()->pustu()->anakDari($induk)->create();

        $this->assertTrue($anak->parent->is($induk));
        $this->assertTrue($induk->children->contains($anak));
    }

    public function test_lokasi_penyimpanan_berelasi_ke_fasilitas(): void
    {
        $fasilitas = Fasilitas::factory()->create();
        $lokasi = LokasiPenyimpanan::factory()->ruangObat()->create(['fasilitas_id' => $fasilitas->id]);

        $this->assertTrue($lokasi->fasilitas->is($fasilitas));
        $this->assertCount(1, $fasilitas->lokasiPenyimpanan);
    }

    public function test_formularium_item_unik_per_formularium_dan_obat(): void
    {
        $formularium = Formularium::factory()->create();
        $obat = Obat::factory()->create();

        FormulariumItem::factory()->create([
            'formularium_id' => $formularium->id,
            'obat_id' => $obat->id,
        ]);

        $this->expectException(QueryException::class);

        FormulariumItem::factory()->create([
            'formularium_id' => $formularium->id,
            'obat_id' => $obat->id,
        ]);
    }

    public function test_relasi_belongs_to_many_formularium_obat(): void
    {
        $formularium = Formularium::factory()->create();
        $obat = Obat::factory()->create();

        $formularium->obat()->attach($obat->id, ['wajib' => true]);

        $this->assertCount(1, $formularium->obat);
        $this->assertTrue((bool) $formularium->obat->first()->pivot->wajib);
    }

    public function test_scope_aktif_menyaring_data_nonaktif(): void
    {
        Satuan::factory()->create();
        Satuan::factory()->nonaktif()->create();

        $this->assertSame(1, Satuan::query()->aktif()->count());
        $this->assertSame(2, Satuan::query()->count());
    }

    public function test_scope_golongan_obat(): void
    {
        Obat::factory()->create();
        Obat::factory()->bmhp()->create();

        $this->assertSame(1, Obat::query()->golongan(Obat::GOLONGAN_BMHP)->count());
    }

    public function test_pengguna_fasilitas_unik_dan_scope_aktif(): void
    {
        $user = User::factory()->create();
        $fasilitas = Fasilitas::factory()->create();

        PenggunaFasilitas::factory()->create([
            'user_id' => $user->id,
            'fasilitas_id' => $fasilitas->id,
        ]);

        $this->assertCount(1, $user->fasilitas);
        $this->assertTrue((bool) $user->fasilitas->first()->pivot->aktif);
        $this->assertSame($fasilitas->id, $user->fasilitas->first()->id);

        $this->expectException(QueryException::class);

        PenggunaFasilitas::factory()->create([
            'user_id' => $user->id,
            'fasilitas_id' => $fasilitas->id,
        ]);
    }

    public function test_scope_pengguna_di_fasilitas(): void
    {
        $fasilitasA = Fasilitas::factory()->create();
        $fasilitasB = Fasilitas::factory()->create();

        $userA = User::factory()->create();
        $userB = User::factory()->create();

        PenggunaFasilitas::factory()->create(['user_id' => $userA->id, 'fasilitas_id' => $fasilitasA->id]);
        PenggunaFasilitas::factory()->create(['user_id' => $userB->id, 'fasilitas_id' => $fasilitasB->id]);

        $this->assertSame(1, User::query()->diFasilitas($fasilitasA->id)->count());
        $this->assertTrue(User::query()->diFasilitas($fasilitasA->id)->first()->is($userA));
    }
}
