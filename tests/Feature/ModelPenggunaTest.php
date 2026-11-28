<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\GoogleWhitelist;
use App\Models\PenggunaTerhubung;
use App\Models\User;
use Database\Seeders\PeranSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ModelPenggunaTest extends TestCase
{
    use RefreshDatabase;

    public function test_kolom_tambahan_users_tersedia_dan_di_cast(): void
    {
        $user = User::factory()->penuh()->create();

        $this->assertTrue($user->two_factor_aktif);
        $this->assertInstanceOf(Carbon::class, $user->last_login_at);
        $this->assertSame('aktif', $user->status);
    }

    public function test_two_factor_secret_terenkripsi_di_database(): void
    {
        $user = User::factory()->create(['two_factor_secret' => 'rahasia-uji']);

        $raw = DB::table('users')->where('id', $user->id)->value('two_factor_secret');

        $this->assertNotSame('rahasia-uji', $raw);
        $this->assertSame('rahasia-uji', $user->fresh()->two_factor_secret);
    }

    public function test_relasi_pengguna_terhubung_dan_audit_log(): void
    {
        $user = User::factory()->create();

        PenggunaTerhubung::factory()->create(['user_id' => $user->id]);
        AuditLog::factory()->login()->create(['user_id' => $user->id]);

        $this->assertCount(1, $user->terhubung);
        $this->assertCount(1, $user->auditLog);
    }

    public function test_audit_log_hanya_memiliki_created_at(): void
    {
        $log = AuditLog::factory()->create();

        $this->assertNotNull($log->created_at);
        $this->assertNull(AuditLog::UPDATED_AT);
    }

    public function test_audit_log_menyimpan_json_sebagai_array(): void
    {
        $log = AuditLog::factory()->create([
            'data_lama' => ['stok' => 10],
            'data_baru' => ['stok' => 8],
        ]);

        $this->assertSame(10, $log->fresh()->data_lama['stok']);
        $this->assertSame(8, $log->fresh()->data_baru['stok']);
    }

    public function test_google_whitelist_unik_per_email(): void
    {
        $email = 'petugas@dinkes.test';
        GoogleWhitelist::factory()->create(['email' => $email]);

        $this->expectException(QueryException::class);

        GoogleWhitelist::factory()->create(['email' => $email]);
    }

    public function test_pengguna_mendapat_peran_spatie(): void
    {
        $this->seed(PeranSeeder::class);

        $user = User::factory()->create();
        $user->assignRole('APOTEKER_PUSKESMAS');

        $this->assertTrue($user->hasRole('APOTEKER_PUSKESMAS'));
        $this->assertTrue($user->hasPermissionTo('stok.mutasi'));
        $this->assertFalse($user->hasPermissionTo('audit.lihat'));
    }
}
