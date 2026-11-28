<?php

namespace App\Http\Requests\Master;

use App\Models\Satuan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SatuanRequest extends FormRequest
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
        /** @var Satuan|null $satuan */
        $satuan = $this->route('satuan');

        return [
            'kode' => [
                'required', 'string', 'max:20',
                Rule::unique('satuan', 'kode')->ignore($satuan?->id),
            ],
            'nama' => ['required', 'string', 'max:50'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'kode' => 'kode satuan',
            'nama' => 'nama satuan',
        ];
    }
}
