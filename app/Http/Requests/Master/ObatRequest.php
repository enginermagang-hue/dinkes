<?php

namespace App\Http\Requests\Master;

use App\Models\Obat;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ObatRequest extends FormRequest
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
        /** @var Obat|null $obat */
        $obat = $this->route('obat');

        return [
            'kode' => [
                'required', 'string', 'max:30',
                Rule::unique('obat', 'kode')->ignore($obat?->id),
            ],
            'nama_generik' => ['required', 'string', 'max:150'],
            'nama_merek' => ['nullable', 'string', 'max:150'],
            'kategori_obat_id' => ['nullable', 'integer', 'exists:kategori_obat,id'],
            'satuan_id' => ['required', 'integer', 'exists:satuan,id'],
            'bentuk_sediaan' => ['required', 'string', 'max:50'],
            'kekuatan' => ['nullable', 'string', 'max:50'],
            'golongan' => ['required', 'string', Rule::in(Obat::GOLONGAN)],
            'nomor_izin_edar' => ['nullable', 'string', 'max:50'],
            'konversi_kemasan' => ['nullable', 'integer', 'min:1'],
            'satuan_kemasan' => ['nullable', 'string', 'max:30'],
            'kondisi_simpan' => ['nullable', 'string', 'max:50'],
            'lead_time_hari' => ['required', 'integer', 'min:0', 'max:365'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'kode' => 'kode obat',
            'nama_generik' => 'nama generik',
            'nama_merek' => 'nama merek',
            'kategori_obat_id' => 'kategori obat',
            'satuan_id' => 'satuan',
            'bentuk_sediaan' => 'bentuk sediaan',
            'kekuatan' => 'kekuatan',
            'golongan' => 'golongan',
            'nomor_izin_edar' => 'nomor izin edar',
            'konversi_kemasan' => 'konversi kemasan',
            'satuan_kemasan' => 'satuan kemasan',
            'kondisi_simpan' => 'kondisi simpan',
            'lead_time_hari' => 'lead time (hari)',
        ];
    }
}
