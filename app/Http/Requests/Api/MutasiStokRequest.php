<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class MutasiStokRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('stok.mutasi') ?? false;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'lokasi_penyimpanan_id' => ['required', 'integer', 'exists:lokasi_penyimpanan,id'],
            'obat_id' => ['required', 'integer', 'exists:obat,id'],
            'jumlah' => ['required_unless:jenis,penyesuaian', 'integer', 'min:1'],
            'jenis' => ['required', 'in:masuk,keluar,penyesuaian'],
            'saldo_baru' => ['required_if:jenis,penyesuaian', 'integer', 'min:0'],
            'batch_id' => ['nullable', 'integer', 'exists:batch,id'],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'lokasi_penyimpanan_id' => 'lokasi penyimpanan',
            'obat_id' => 'obat',
            'jumlah' => 'jumlah',
            'saldo_baru' => 'saldo baru',
        ];
    }
}
