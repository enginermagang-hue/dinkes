<?php

namespace App\Exceptions;

use RuntimeException;

class StokTidakCukupException extends RuntimeException
{
    public static function untuk(int $obatId, int $diminta, int $tersedia): self
    {
        return new self("Stok obat #{$obatId} tidak cukup: diminta {$diminta}, tersedia {$tersedia}.");
    }
}
