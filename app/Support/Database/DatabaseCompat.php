<?php

namespace App\Support\Database;

use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Pembangun ekspresi SQL yang portabel antara SQLite (dev/test) dan MySQL 8 (produksi).
 *
 * Seluruh service layer WAJIB memakai helper ini untuk pola yang dialeknya berbeda,
 * dan DILARANG menulis DB::raw() dengan sintaks spesifik satu database secara langsung.
 * Cabang MySQL belum terverifikasi eksekusinya sampai database MySQL tersedia;
 * lihat TECH-STACK.md bagian 6.5.
 */
class DatabaseCompat
{
    /**
     * Nama driver koneksi aktif: 'sqlite', 'mysql', dst.
     */
    public static function driver(?string $connection = null): string
    {
        return DB::connection($connection)->getDriverName();
    }

    public static function isMysql(?string $connection = null): bool
    {
        return self::driver($connection) === 'mysql';
    }

    public static function isSqlite(?string $connection = null): bool
    {
        return self::driver($connection) === 'sqlite';
    }

    /**
     * Ekspresi pemotongan tanggal untuk GROUP BY/SELECT agregat per periode.
     *
     * @param  string  $column  Nama kolom, boleh memakai prefix tabel ('tabel.kolom').
     * @param  string  $granularity  'year', 'month', atau 'day'.
     * @return string Ekspresi SQL mentah, bungkus dengan DB::raw() atau *_raw().
     */
    public static function dateTrunc(string $column, string $granularity = 'month', ?string $connection = null): string
    {
        $wrapped = self::wrap($column, $connection);

        if (! in_array($granularity, ['year', 'month', 'day'], true)) {
            throw new \InvalidArgumentException("Granularitas '{$granularity}' tidak didukung. Pakai: year, month, day.");
        }

        if (self::isMysql($connection)) {
            $format = match ($granularity) {
                'year' => '%Y',
                'month' => '%Y-%m',
                'day' => '%Y-%m-%d',
            };

            return "DATE_FORMAT({$wrapped}, '{$format}')";
        }

        $format = match ($granularity) {
            'year' => '%Y',
            'month' => '%Y-%m',
            'day' => '%Y-%m-%d',
        };

        return "strftime('{$format}', {$wrapped})";
    }

    /**
     * Ekspresi agregasi string sebaris GROUP_CONCAT dengan separator eksplisit.
     *
     * MySQL memakai klausa SEPARATOR sedangkan SQLite memakai argumen kedua,
     * sehingga pemanggilan langsung tanpa helper pasti rusak di salah satunya.
     */
    public static function groupConcat(string $column, string $separator = ', ', bool $distinct = false, ?string $connection = null): string
    {
        $wrapped = self::wrap($column, $connection);
        $quotedSeparator = self::quote($separator, $connection);
        $distinctKeyword = $distinct ? 'DISTINCT ' : '';

        if (self::isMysql($connection)) {
            return "GROUP_CONCAT({$distinctKeyword}{$wrapped} SEPARATOR {$quotedSeparator})";
        }

        return "GROUP_CONCAT({$distinctKeyword}{$wrapped}, {$quotedSeparator})";
    }

    /**
     * Pencarian teks lintas kolom yang portabel (LIKE dengan escaping wildcard).
     *
     * `%`, `_`, dan `\` pada kata kunci di-escape agar diperlakukan harfiah.
     * Klausa ESCAPE ditulis eksplisit karena SQLite tidak mengenal backslash
     * sebagai karakter escape bawaan (MySQL iya). Klausa ini valid di kedua dialek.
     * Upgrade ke MATCH..AGAINST (MySQL fulltext) dilakukan nanti setelah index
     * fulltext tersedia; seluruh pemanggil cukup lewat helper ini.
     *
     * @param  Builder|EloquentBuilder<*>  $query
     * @param  string|array<int, string>  $columns
     * @return Builder|EloquentBuilder<*>
     */
    public static function likeSearch(Builder|EloquentBuilder $query, string|array $columns, string $term): Builder|EloquentBuilder
    {
        $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term);
        $pattern = "%{$escaped}%";

        return $query->where(function (Builder|EloquentBuilder $group) use ($columns, $pattern): void {
            $grammar = $group->getGrammar();

            foreach ((array) $columns as $column) {
                $group->orWhereRaw($grammar->wrap($column).' LIKE ? ESCAPE ?', [$pattern, '\\']);
            }
        });
    }

    /**
     * Ekspresi ekstraksi nilai dari kolom JSON memakai operator ->>.
     * Operator ini didukung MySQL 8 maupun SQLite modern (>= 3.38).
     *
     * @param  string  $path  Path JSON tanpa pembungkus kutip, mis. '$.nama'.
     */
    public static function jsonExtract(string $column, string $path, ?string $connection = null): string
    {
        $wrapped = self::wrap($column, $connection);
        $quotedPath = self::quote($path, $connection);

        return "{$wrapped} ->> {$quotedPath}";
    }

    /**
     * Bungkus nama kolom/tabel memakai grammar koneksi aktif.
     */
    protected static function wrap(string $column, ?string $connection = null): string
    {
        return DB::connection($connection)->getQueryGrammar()->wrap($column);
    }

    /**
     * Kutip string literal memakai PDO koneksi aktif.
     */
    protected static function quote(string $value, ?string $connection = null): string
    {
        $quoted = DB::connection($connection)->getPdo()->quote($value);

        if ($quoted === false) {
            throw new \RuntimeException('Gagal mengutip string literal untuk query.');
        }

        return $quoted;
    }
}
