<?php

namespace App\Http\Requests\Master;

use App\Models\LokasiPenyimpanan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LokasiPenyimpananRequest extends FormRequest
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
        return [
            'fasilitas_id' => ['required', 'integer', 'exists:fasilitas,id'],
            'nama' => ['required', 'string', 'max:100'],
            'jenis' => ['required', 'string', Rule::in(LokasiPenyimpanan::JENIS)],
            'zona' => ['nullable', 'string', 'max:100'],
            'suhu' => ['nullable', 'string', 'max:50'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'fasilitas_id' => 'fasilitas',
            'nama' => 'nama lokasi',
            'jenis' => 'jenis lokasi',
            'zona' => 'zona',
            'suhu' => 'suhu',
        ];
    }
}
