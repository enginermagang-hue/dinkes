<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Auth\QrUri;
use App\Support\Auth\Totp;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QrDuaFaktorTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Signature byte sebuah berkas PNG.
     */
    private const PNG_SIGNATURE = "\x89PNG\r\n\x1a\n";

    private function penggunaWajib2fa(): User
    {
        $this->seed(PeranSeeder::class);

        $pengguna = User::factory()->create();
        $pengguna->assignRole('ADMIN_DINKES');

        return $pengguna;
    }

    public function test_qr_uri_menghasilkan_data_uri_png_yang_valid(): void
    {
        $uri = Totp::uri('apoteker@dinkes.test', Totp::buatSecret(), 'SMSOD');
        $qr = QrUri::untukOtp($uri);

        $this->assertStringStartsWith('data:image/png;base64,', $qr);

        $biner = base64_decode(substr($qr, strlen('data:image/png;base64,')), true);

        $this->assertNotFalse($biner);
        $this->assertStringStartsWith(self::PNG_SIGNATURE, $biner);
        // QR harus punya dimensi nyata, bukan gambar kosong.
        $ukuran = getimagesizefromstring($biner);
        $this->assertNotFalse($ukuran);
        $this->assertGreaterThan(100, $ukuran[0]);
        $this->assertSame($ukuran[0], $ukuran[1]);
    }

    public function test_qr_berbeda_untuk_uri_berbeda(): void
    {
        $secretA = Totp::buatSecret();
        $secretB = Totp::buatSecret();

        $qrA = QrUri::untukOtp(Totp::uri('a@dinkes.test', $secretA, 'SMSOD'));
        $qrB = QrUri::untukOtp(Totp::uri('b@dinkes.test', $secretB, 'SMSOD'));

        $this->assertNotSame($qrA, $qrB);
    }

    public function test_halaman_setup_menampilkan_gambar_qr(): void
    {
        $pengguna = $this->penggunaWajib2fa();

        $respons = $this->actingAs($pengguna)->get(route('two-factor.setup'))->assertOk();

        $respons->assertSee('alt="Kode QR untuk aplikasi authenticator"', false);
        $respons->assertSee('data:image/png;base64,', false);
        $respons->assertSee('Secret manual', false);
    }

    public function test_uri_otp_deterministik_untuk_secret_yang_sama(): void
    {
        $secret = Totp::buatSecret();

        $a = Totp::uri('apoteker@dinkes.test', $secret, 'SMSOD');
        $b = Totp::uri('apoteker@dinkes.test', $secret, 'SMSOD');

        $this->assertSame($a, $b);
        $this->assertStringContainsString('secret='.$secret, $a);
        $this->assertStringContainsString('issuer=SMSOD', $a);
    }

    /**
     * milon/barcode memilih pola mask QR secara acak, sehingga byte PNG dapat
     * berbeda antar pemanggilan untuk data yang sama. Yang harus deterministik
     * adalah URI otpauth, bukan byte gambar.
     */
    public function test_qr_menyertakan_quiet_zone_sesuai_spesifikasi(): void
    {
        $uri = Totp::uri('uji@dinkes.test', Totp::buatSecret(), 'SMSOD');
        $biner = base64_decode(substr(QrUri::untukOtp($uri), 22), true);

        $ukuran = getimagesizefromstring($biner);

        // Lebar = (jumlah modul * modul) + 2 * quiet zone; quiet zone minimal 4 modul.
        $lebarModul = $ukuran[0] - (2 * QrUri::QUIET_ZONE);
        $this->assertGreaterThan(0, $lebarModul);
        $this->assertSame(0, $lebarModul % QrUri::MODUL);

        // Sudut kiri atas harus putih (bagian quiet zone). PNG milon memakai
        // palet, sehingga warna dibaca lewat imagecolorsforindex.
        $gambar = imagecreatefromstring($biner);
        $warna = imagecolorsforindex($gambar, imagecolorat($gambar, 0, 0));

        $this->assertSame(255, $warna['red'], 'Quiet zone harus berwarna putih.');
        $this->assertSame(255, $warna['green']);
        $this->assertSame(255, $warna['blue']);
    }

    public function test_halaman_tantangan_tidak_menampilkan_qr(): void
    {
        $pengguna = User::factory()->create([
            'two_factor_secret' => Totp::buatSecret(),
            'two_factor_aktif' => true,
        ]);

        $this->withSession(['auth.2fa.user_id' => $pengguna->id]);

        $this->get(route('two-factor.challenge'))
            ->assertOk()
            ->assertDontSee('data:image/png;base64,', false);
    }
}
