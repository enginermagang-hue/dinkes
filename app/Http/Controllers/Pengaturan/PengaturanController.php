<?php

namespace App\Http\Controllers\Pengaturan;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pengaturan\PengaturanRequest;
use App\Services\Pengaturan\PengaturanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PengaturanController extends Controller
{
    public function index(PengaturanService $service): View
    {
        return view('pengaturan.index', [
            'judul' => 'Pengaturan',
            'deskripsi' => 'Konfigurasi global aplikasi.',
            'perHalaman' => $service->perHalaman(),
            'minPerHalaman' => PengaturanService::PER_HALAMAN_MIN,
            'maxPerHalaman' => PengaturanService::PER_HALAMAN_MAX,
            'defaultPerHalaman' => PengaturanService::PER_HALAMAN_DEFAULT,
        ]);
    }

    public function update(PengaturanRequest $request, PengaturanService $service): RedirectResponse
    {
        $service->simpanPerHalaman(
            (int) $request->validated('tabel_per_halaman'),
            $request->user()
        );

        return back()->with('status', 'Pengaturan tabel berhasil diperbarui.');
    }
}
