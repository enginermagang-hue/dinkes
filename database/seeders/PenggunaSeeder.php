<?php

namespace Database\Seeders;

use App\Models\Fasilitas;
use App\Models\PenggunaFasilitas;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class PenggunaSeeder extends Seeder
{
    /**
     * Akun awal untuk pengembangan lokal. Jangan dijalankan di produksi.
     */
    public function run(): void
    {
        $akun = [
            [
                'username' => 'admin.dinas',
                'name' => 'Administrator Dinas',
                'email' => 'admin.dinas@dinkes.test',
                'peran' => 'ADMIN_DINKES',
            ],
            [
                'username' => 'apoteker.pkm',
                'name' => 'Apoteker Puskesmas',
                'email' => 'apoteker.pkm@dinkes.test',
                'peran' => 'APOTEKER_PUSKESMAS',
            ],
            [
                'username' => 'petugas.gudang',
                'name' => 'Petugas Gudang',
                'email' => 'petugas.gudang@dinkes.test',
                'peran' => 'PETUGAS_GUDANG',
            ],
            [
                'username' => 'pimpinan',
                'name' => 'Kepala Fasilitas',
                'email' => 'pimpinan@dinkes.test',
                'peran' => 'KEPALA_PUSKESMAS',
            ],
            [
                'username' => 'auditor',
                'name' => 'Auditor Internal',
                'email' => 'auditor@dinkes.test',
                'peran' => 'AUDITOR',
            ],
        ];

        foreach ($akun as $data) {
            $user = User::query()->updateOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'username' => $data['username'],
                    'password' => Hash::make('password'),
                    'status' => User::STATUS_AKTIF,
                    'email_verified_at' => now(),
                ]
            );

            $user->syncRoles([$data['peran']]);

            $fasilitas = $data['peran'] === 'ADMIN_DINKES'
                ? Fasilitas::query()->first()
                : Fasilitas::query()->where('kode', 'PKM001')->first();

            if ($fasilitas !== null) {
                $user->update(['fasilitas_utama_id' => $fasilitas->id]);

                PenggunaFasilitas::query()->updateOrCreate(
                    ['user_id' => $user->id, 'fasilitas_id' => $fasilitas->id],
                    ['aktif' => true]
                );
            }
        }
    }
}
