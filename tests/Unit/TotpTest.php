<?php

namespace Tests\Unit;

use App\Support\Auth\Totp;
use Tests\TestCase;

class TotpTest extends TestCase
{
    public function test_secret_base32_dapat_dibaca_kembali(): void
    {
        $secret = Totp::buatSecret();
        $asli = random_bytes(20);

        $this->assertMatchesRegularExpression('/^[A-Z2-7]+$/', $secret);
        $this->assertSame($asli, Totp::base32Decode(Totp::base32Encode($asli)));
    }

    public function test_kode_sesuai_vektor_uji_rfc_6238(): void
    {
        // Vektor uji RFC 6238 untuk SHA1: secret "12345678901234567890", waktu 59.
        $secret = Totp::base32Encode('12345678901234567890');

        $this->assertSame('287082', Totp::kode($secret, 59));
    }

    public function test_verifikasi_menerima_kode_saat_ini(): void
    {
        $secret = Totp::buatSecret();
        $kode = Totp::kode($secret);

        $this->assertTrue(Totp::verifikasi($secret, $kode));
    }

    public function test_verifikasi_menolak_kode_salah_dan_format_bukan_enam_digit(): void
    {
        $secret = Totp::buatSecret();

        $this->assertFalse(Totp::verifikasi($secret, '000000') && Totp::kode($secret) !== '000000');
        $this->assertFalse(Totp::verifikasi($secret, 'abcdef'));
        $this->assertFalse(Totp::verifikasi($secret, '12345'));
    }

    public function test_verifikasi_menerima_kode_satu_jendela_sebelumnya(): void
    {
        $secret = Totp::buatSecret();
        $kodeSebelumnya = Totp::kode($secret, time() - Totp::PERIODE);

        $this->assertTrue(Totp::verifikasi($secret, $kodeSebelumnya));
    }

    public function test_uri_otpauth_memuat_secret_dan_issuer(): void
    {
        $uri = Totp::uri('apoteker@dinkes.test', 'ABCDEF234567', 'SMSOD');

        $this->assertStringStartsWith('otpauth://totp/', $uri);
        $this->assertStringContainsString('secret=ABCDEF234567', $uri);
        $this->assertStringContainsString('issuer=SMSOD', $uri);
    }
}
