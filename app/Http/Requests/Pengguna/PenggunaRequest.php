<?php

namespace App\Http\Requests\Pengguna;

use App\Models\User;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

class PenggunaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('pengguna.kelola') ?? false;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $target = $this->route('pengguna');
        $id = $target instanceof User ? $target->id : null;

        return [
            'name' => ['required', 'string', 'max:150'],
            'username' => [
                'required',
                'string',
                'max:50',
                'regex:/^[A-Za-z0-9._-]+$/',
                Rule::unique('users', 'username')->ignore($id),
            ],
            'email' => [
                'required',
                'string',
                'email',
                'max:150',
                Rule::unique('users', 'email')->ignore($id),
            ],
            'password' => [
                $id === null ? 'required' : 'nullable',
                'string',
                'confirmed',
                Password::min(12)->letters()->numbers()->symbols(),
            ],
            'status' => ['required', Rule::in(User::STATUS)],
            'fasilitas_utama_id' => ['nullable', 'integer', 'exists:fasilitas,id'],
            'peran' => ['required', 'array', 'min:1'],
            'peran.*' => ['string', Rule::in(array_keys(PeranSeeder::PERAN))],
            'fasilitas' => ['nullable', 'array'],
            'fasilitas.*' => ['integer', 'exists:fasilitas,id'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $target = $this->route('pengguna');

                if (! $target instanceof User || ! $target->is($this->user())) {
                    return;
                }

                if (! in_array('ADMIN_DINKES', (array) $this->input('peran', []), true)) {
                    $validator->errors()->add(
                        'peran',
                        'Anda tidak dapat mencabut peran Administrator Dinas dari akun sendiri.'
                    );
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'nama lengkap',
            'username' => 'nama pengguna',
            'email' => 'email',
            'password' => 'kata sandi',
            'status' => 'status',
            'fasilitas_utama_id' => 'fasilitas utama',
            'peran' => 'peran',
            'fasilitas' => 'penugasan fasilitas',
        ];
    }
}
