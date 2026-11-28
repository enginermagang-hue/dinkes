<?php

namespace App\Http\Requests\Master;

use App\Models\Formularium;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FormulariumRequest extends FormRequest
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
            'nama' => ['required', 'string', 'max:100'],
            'jenis_fasilitas' => ['required', 'string', Rule::in(Formularium::JENIS_FASILITAS)],
            'berlaku_mulai' => ['required', 'date'],
            'berlaku_sampai' => ['nullable', 'date', 'after_or_equal:berlaku_mulai'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'nama' => 'nama formularium',
            'jenis_fasilitas' => 'jenis fasilitas',
            'berlaku_mulai' => 'berlaku mulai',
            'berlaku_sampai' => 'berlaku sampai',
        ];
    }
}
