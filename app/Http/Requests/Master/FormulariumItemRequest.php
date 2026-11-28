<?php

namespace App\Http\Requests\Master;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FormulariumItemRequest extends FormRequest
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
            'obat_id' => [
                'required', 'integer', 'exists:obat,id',
                Rule::unique('formularium_item', 'obat_id')
                    ->where('formularium_id', $this->route('formularium')?->id),
            ],
            'wajib' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'obat_id' => 'obat',
            'wajib' => 'wajib',
        ];
    }
}
