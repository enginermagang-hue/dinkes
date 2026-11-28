<?php

namespace App\Http\Controllers\Pengguna;

use App\Http\Controllers\Controller;
use Database\Seeders\PeranSeeder;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class PeranController extends Controller
{
    public function index(Request $request): View
    {
        $daftar = Role::query()
            ->withCount(['users', 'permissions'])
            ->orderBy('name')
            ->get();

        $terpilih = $request->string('peran')->toString();

        if (! array_key_exists($terpilih, PeranSeeder::PERAN)) {
            $terpilih = 'ADMIN_DINKES';
        }

        $role = Role::findByName($terpilih, 'web');

        return view('pengguna.peran', [
            'judul' => 'Peran dan Hak Akses',
            'deskripsi' => '15 peran baku beserta matriks izin per modul.',
            'daftar' => $daftar,
            'terpilih' => $terpilih,
            'role' => $role,
            'izin' => $role->permissions->pluck('name')->all(),
            'labelPeran' => PeranSeeder::PERAN,
            'cakupanPeran' => PeranSeeder::CAKUPAN,
            'grupIzin' => PeranSeeder::GRUP_IZIN,
        ]);
    }
}
