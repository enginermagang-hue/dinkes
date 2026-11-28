<?php

namespace App\Http\Requests\Pengaturan;

use App\Services\Pengaturan\PengaturanService;
use Illuminate\Foundation\Http\FormRequest;

class PengaturanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('pengaturan.kelola') ?? false;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'tabel_per_halaman' => [
                'required',
                'integer',
                'min:'.PengaturanService::PER_HALAMAN_MIN,
                'max:'.PengaturanService::PER_HALAMAN_MAX,
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'tabel_per_halaman' => 'jumlah baris per halaman',
        ];
    }
}
