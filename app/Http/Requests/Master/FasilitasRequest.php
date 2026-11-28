<?php

namespace App\Http\Requests\Master;

use App\Models\Fasilitas;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FasilitasRequest extends FormRequest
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
        /** @var Fasilitas|null $fasilitas */
        $fasilitas = $this->route('fasilitas');

        return [
            'kode' => [
                'required', 'string', 'max:30',
                Rule::unique('fasilitas', 'kode')->ignore($fasilitas?->id),
            ],
            'nama' => ['required', 'string', 'max:150'],
            'jenis' => ['required', 'string', Rule::in(Fasilitas::JENIS)],
            'parent_id' => [
                'nullable', 'integer', 'exists:fasilitas,id', 'required_if:jenis,pustu',
                function (string $atribut, mixed $nilai, callable $gagal): void {
                    if ($this->string('jenis')->toString() !== Fasilitas::JENIS_PUSTU) {
                        return;
                    }

                    if ($nilai === null || $nilai === '') {
                        $gagal('Pustu wajib memiliki fasilitas induk.');

                        return;
                    }

                    $induk = Fasilitas::query()->find($nilai);

                    if ($induk === null || $induk->jenis !== Fasilitas::JENIS_PUSKESMAS) {
                        $gagal('Induk Pustu harus berjenis Puskesmas.');
                    }
                },
            ],
            'alamat' => ['nullable', 'string', 'max:2000'],
            'telepon' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:100'],
            'kepala_nama' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'kode' => 'kode fasilitas',
            'nama' => 'nama fasilitas',
            'jenis' => 'jenis fasilitas',
            'parent_id' => 'fasilitas induk',
            'kepala_nama' => 'nama kepala fasilitas',
        ];
    }
}
