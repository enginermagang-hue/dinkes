<?php

namespace App\Support\Auth;

/**
 * Implementasi TOTP (RFC 6238) tanpa dependensi eksternal.
 * Digunakan untuk 2FA sesuai PRD bagian 8.9.3 butir 5.
 */
class Totp
{
    private const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    /**
     * Panjang periode dalam detik.
     */
    public const PERIODE = 30;

    /**
     * Jumlah digit kode.
     */
    public const DIGIT = 6;

    /**
     * Buat secret acak dalam bentuk base32.
     */
    public static function buatSecret(int $panjangByte = 20): string
    {
        return self::base32Encode(random_bytes($panjangByte));
    }

    /**
     * Kode TOTP untuk secret dan waktu tertentu.
     */
    public static function kode(string $secret, ?int $timestamp = null): string
    {
        $timestamp ??= time();
        $counter = intdiv($timestamp, self::PERIODE);

        $binaryCounter = pack('N*', 0).pack('N*', $counter);
        $hash = hash_hmac('sha1', $binaryCounter, self::base32Decode($secret), true);

        $offset = ord(substr($hash, -1)) & 0x0F;
        $bagian = substr($hash, $offset, 4);
        $nilai = unpack('N', $bagian)[1] & 0x7FFFFFFF;

        return str_pad((string) ($nilai % (10 ** self::DIGIT)), self::DIGIT, '0', STR_PAD_LEFT);
    }

    /**
     * Verifikasi kode dengan toleransi sejumlah jendela waktu.
     */
    public static function verifikasi(string $secret, string $kode, int $toleransiJendela = 1): bool
    {
        $kode = preg_replace('/\s+/', '', $kode) ?? '';

        if (! preg_match('/^\d{'.self::DIGIT.'}$/', $kode)) {
            return false;
        }

        $sekarang = time();

        for ($geser = -$toleransiJendela; $geser <= $toleransiJendela; $geser++) {
            $acuan = self::kode($secret, $sekarang + ($geser * self::PERIODE));

            if (hash_equals($acuan, $kode)) {
                return true;
            }
        }

        return false;
    }

    /**
     * URI otpauth untuk aplikasi authenticator atau QR code.
     */
    public static function uri(string $label, string $secret, string $issuer): string
    {
        $params = http_build_query([
            'secret' => $secret,
            'issuer' => $issuer,
            'algorithm' => 'SHA1',
            'digits' => self::DIGIT,
            'period' => self::PERIODE,
        ], '', '&', PHP_QUERY_RFC3986);

        return 'otpauth://totp/'.rawurlencode($issuer.':'.$label).'?'.$params;
    }

    public static function base32Encode(string $data): string
    {
        $bits = '';

        foreach (str_split($data) as $char) {
            $bits .= str_pad(decbin(ord($char)), 8, '0', STR_PAD_LEFT);
        }

        $hasil = '';

        foreach (str_split($bits, 5) as $potongan) {
            $hasil .= self::ALPHABET[bindec(str_pad($potongan, 5, '0'))];
        }

        return $hasil;
    }

    public static function base32Decode(string $encoded): string
    {
        $encoded = strtoupper(preg_replace('/[^A-Z2-7]/i', '', $encoded) ?? '');
        $bits = '';

        foreach (str_split($encoded) as $char) {
            $posisi = strpos(self::ALPHABET, $char);

            if ($posisi === false) {
                continue;
            }

            $bits .= str_pad(decbin($posisi), 5, '0', STR_PAD_LEFT);
        }

        $hasil = '';

        foreach (str_split($bits, 8) as $potongan) {
            if (strlen($potongan) === 8) {
                $hasil .= chr(bindec($potongan));
            }
        }

        return $hasil;
    }
}
