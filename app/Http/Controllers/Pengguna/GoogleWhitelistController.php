<?php

namespace App\Http\Controllers\Pengguna;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Master\Concerns\MengelolaMaster;
use App\Http\Requests\Pengguna\GoogleWhitelistRequest;
use App\Models\GoogleWhitelist;
use App\Models\PenggunaTerhubung;
use App\Models\User;
use App\Services\Pengguna\GoogleWhitelistService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GoogleWhitelistController extends Controller
{
    use MengelolaMaster;

    public function index(Request $request): View|JsonResponse
    {
        $cari = trim($request->string('cari')->toString());

        $query = GoogleWhitelist::query()->with('penyetuju:id,name');

        $this->terapkanPencarian($query, $cari, ['email']);

        $daftar = $query->orderByDesc('id')->paginate($this->perHalaman())->withQueryString();

        if (($balasan = $this->balasIndex($request, 'pengguna.whitelist._baris', $daftar)) !== null) {
            return $balasan;
        }

        $penggunaPerEmail = User::query()
            ->whereNotNull('email')
            ->get(['id', 'name', 'username', 'email'])
            ->mapWithKeys(fn (User $pengguna): array => [mb_strtolower((string) $pengguna->email) => $pengguna]);

        return view('pengguna.whitelist', [
            'judul' => 'Google Whitelist',
            'deskripsi' => 'Email Google yang diizinkan login, hanya untuk peran non-administrator.',
            'daftar' => $daftar,
            'cari' => $cari,
            'penggunaPerEmail' => $penggunaPerEmail,
            'terhubung' => PenggunaTerhubung::query()
                ->with('user:id,name,username,email')
                ->latest('id')
                ->get(),
        ]);
    }

    public function store(GoogleWhitelistRequest $request, GoogleWhitelistService $service): JsonResponse|RedirectResponse
    {
        $service->tambah((string) $request->validated('email'));

        return $this->berhasil('Email ditambahkan ke whitelist.');
    }

    public function toggle(GoogleWhitelist $whitelist, GoogleWhitelistService $service): JsonResponse|RedirectResponse
    {
        $service->balikStatus($whitelist);

        return $this->berhasil(
            $whitelist->aktif ? 'Email diaktifkan kembali.' : 'Email dinonaktifkan.'
        );
    }

    public function destroy(GoogleWhitelist $whitelist, GoogleWhitelistService $service): JsonResponse|RedirectResponse
    {
        $service->hapus($whitelist);

        return $this->berhasil('Email dihapus dari whitelist.');
    }
}
