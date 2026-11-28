<?php

namespace App\Http\Requests\Master;

use App\Models\KategoriObat;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class KategoriObatRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('obat.kelola') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var KategoriObat|null $kategori */
        $kategori = $this->route('kategoriObat');

        return [
            'kode' => [
                'required', 'string', 'max:20',
                Rule::unique('kategori_obat', 'kode')->ignore($kategori?->id),
            ],
            'nama' => ['required', 'string', 'max:80'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'kode' => 'kode kategori',
            'nama' => 'nama kategori',
        ];
    }
}
