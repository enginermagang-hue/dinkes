<?php

namespace App\Models;

use Database\Factories\PengaturanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pengaturan global aplikasi dalam bentuk pasangan kunci-nilai.
 */
#[Table(name: 'pengaturan')]
#[Fillable(['kunci', 'nilai', 'diperbarui_oleh'])]
#[UseFactory(PengaturanFactory::class)]
class Pengaturan extends Model
{
    use HasFactory;

    /**
     * @return BelongsTo<User, $this>
     */
    public function diperbaruiOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diperbarui_oleh');
    }

    #[Scope]
    protected function kunci(Builder $query, string $kunci): void
    {
        $query->where('kunci', $kunci);
    }
}
