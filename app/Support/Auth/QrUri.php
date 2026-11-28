<?php

namespace App\Support\Auth;

use Milon\Barcode\DNS2D;

/**
 * Membuat kode QR untuk URI otpauth TOTP secara server-side memakai
 * milon/barcode yang sudah terpasang (tanpa layanan eksternal).
 */
class QrUri
{
    /**
     * Ukuran satu modul QR dalam piksel.
     */
    public const MODUL = 6;

    /**
     * Quiet zone yang disyaratkan spesifikasi QR adalah empat modul.
     */
    public const QUIET_ZONE = 4 * self::MODUL;

    /**
     * Hasilkan data URI PNG berisi kode QR untuk URI otpauth.
     *
     * Quiet zone wajib ada agar pemindai (termasuk kamera ponsel) dapat
     * mengenali kode; tanpa margin banyak pemindai gagal membaca.
     */
    public static function untukOtp(string $uri, int $modul = self::MODUL): string
    {
        // Tingkat koreksi galat tinggi (H) agar QR tetap terbaca pada layar redup.
        $png = (new DNS2D)
            ->setPadding(4 * $modul)
            ->getBarcodePNG($uri, 'QRCODE,H', $modul, $modul, [0, 0, 0], [255, 255, 255]);

        return 'data:image/png;base64,'.$png;
    }
}
