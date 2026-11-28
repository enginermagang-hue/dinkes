<?php

namespace App\Http\Requests\Master;

use App\Models\Diagnosa;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DiagnosaRequest extends FormRequest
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
        /** @var Diagnosa|null $diagnosa */
        $diagnosa = $this->route('diagnosa');

        return [
            'kode' => [
                'required', 'string', 'max:10',
                Rule::unique('diagnosa', 'kode')->ignore($diagnosa?->id),
            ],
            'nama' => ['required', 'string', 'max:255'],
            'kategori' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'kode' => 'kode ICD-10',
            'nama' => 'nama diagnosa',
            'kategori' => 'kategori penyakit',
        ];
    }
}
