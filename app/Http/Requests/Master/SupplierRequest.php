<?php

namespace App\Http\Requests\Master;

use App\Models\Supplier;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SupplierRequest extends FormRequest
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
        /** @var Supplier|null $supplier */
        $supplier = $this->route('supplier');

        return [
            'kode' => [
                'required', 'string', 'max:30',
                Rule::unique('supplier', 'kode')->ignore($supplier?->id),
            ],
            'nama' => ['required', 'string', 'max:150'],
            'npwp' => ['nullable', 'string', 'max:30'],
            'alamat' => ['nullable', 'string', 'max:1000'],
            'telepon' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:100'],
            'kontak_person' => ['nullable', 'string', 'max:100'],
            'lead_time_hari' => ['required', 'integer', 'min:0', 'max:365'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'kode' => 'kode supplier',
            'nama' => 'nama supplier',
            'lead_time_hari' => 'lead time (hari)',
            'kontak_person' => 'kontak person',
        ];
    }
}
