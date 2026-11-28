<?php

namespace App\Models;

use Database\Factories\FormulariumItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table(name: 'formularium_item')]
#[Fillable(['formularium_id', 'obat_id', 'wajib'])]
#[UseFactory(FormulariumItemFactory::class)]
class FormulariumItem extends Model
{
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'wajib' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Formularium, $this>
     */
    public function formularium(): BelongsTo
    {
        return $this->belongsTo(Formularium::class);
    }

    /**
     * @return BelongsTo<Obat, $this>
     */
    public function obat(): BelongsTo
    {
        return $this->belongsTo(Obat::class);
    }
}
