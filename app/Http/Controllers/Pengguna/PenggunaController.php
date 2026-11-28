<?php

namespace App\Http\Controllers\Pengguna;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Master\Concerns\MengelolaMaster;
use App\Http\Requests\Pengguna\PenggunaRequest;
use App\Models\Fasilitas;
use App\Models\PenggunaTerhubung;
use App\Models\User;
use App\Services\Pengguna\PenggunaService;
use App\Support\Auth\FasilitasAccess;
use Database\Seeders\PeranSeeder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PenggunaController extends Controller
{
    use MengelolaMaster;

    public function index(Request $request): View|JsonResponse
    {
        $pengguna = $request->user();
        $cari = trim($request->string('cari')->toString());

        $peran = $request->string('peran')->toString();
        $peran = array_key_exists($peran, PeranSeeder::PERAN) ? $peran : '';

        $status = $request->string('status')->toString();
        $status = array_key_exists($status, User::STATUS_LABEL) ? $status : '';

        $query = $this->queryTerlihat($pengguna)
            ->with(['roles:id,name', 'fasilitasUtama:id,nama', 'fasilitas:id,nama']);

        $this->terapkanPencarian($query, $cari, ['name', 'username', 'email']);

        if ($peran !== '') {
            $query->whereHas('roles', fn (Builder $roles): Builder => $roles->where('name', $peran));
        }

        if ($status !== '') {
            $query->where('status', $status);
        }

        $daftar = $query
            ->orderBy('name')
            ->paginate($this->perHalaman())
            ->withQueryString();

        if (($balasan = $this->balasIndex($request, 'pengguna._baris', $daftar)) !== null) {
            return $balasan;
        }

        $dasar = $this->queryTerlihat($pengguna);

        return view('pengguna.index', [
            'judul' => 'Manajemen Pengguna',
            'deskripsi' => 'Akun, peran, dan penugasan fasilitas sesuai kewenangan Anda.',
            'daftar' => $daftar,
            'cari' => $cari,
            'peran' => $peran,
            'status' => $status,
            'peranPilihan' => PeranSeeder::PERAN,
            'statusPilihan' => User::STATUS_LABEL,
            'total' => (clone $dasar)->count(),
            'totalAktif' => (clone $dasar)->where('status', User::STATUS_AKTIF)->count(),
            'totalDuaFaktor' => (clone $dasar)->where('two_factor_aktif', true)->count(),
            'totalPerluTindakan' => (clone $dasar)->where('status', '!=', User::STATUS_AKTIF)->count(),
            'totalTerkunci' => (clone $dasar)->where('status', User::STATUS_TERKUNCI)->count(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', User::class);

        return view('pengguna.form', $this->dataForm(null));
    }

    public function store(PenggunaRequest $request, PenggunaService $service): RedirectResponse
    {
        $pengguna = $service->buat($request->validated());

        return redirect()
            ->route('pengguna.show', $pengguna)
            ->with('status', 'Pengguna berhasil ditambahkan.');
    }

    public function show(Request $request, User $pengguna): View
    {
        $this->authorize('view', $pengguna);

        $pengguna->load([
            'roles:id,name',
            'fasilitasUtama:id,nama',
            'fasilitas:id,nama',
            'terhubung',
        ]);

        return view('pengguna.show', [
            'judul' => $pengguna->name,
            'deskripsi' => 'Profil, peran, penugasan, keamanan, dan audit akun.',
            'pengguna' => $pengguna,
            'google' => $pengguna->terhubung
                ->firstWhere('provider', PenggunaTerhubung::PROVIDER_GOOGLE),
            'audit' => $pengguna->auditLog()->latest('id')->limit(10)->get(),
            'bolehKelola' => $request->user()->can('pengguna.kelola'),
            'labelPeran' => PeranSeeder::PERAN,
            'cakupanPeran' => PeranSeeder::CAKUPAN,
        ]);
    }

    public function edit(User $pengguna): View
    {
        $this->authorize('update', $pengguna);

        $pengguna->load(['roles:id,name', 'fasilitas:id']);

        return view('pengguna.form', $this->dataForm($pengguna));
    }

    public function update(PenggunaRequest $request, User $pengguna, PenggunaService $service): RedirectResponse
    {
        $service->perbarui($pengguna, $request->validated());

        return redirect()
            ->route('pengguna.show', $pengguna)
            ->with('status', 'Pengguna berhasil diperbarui.');
    }

    public function ubahStatus(Request $request, User $pengguna, PenggunaService $service): JsonResponse|RedirectResponse
    {
        $this->authorize('update', $pengguna);

        $data = $request->validate([
            'status' => ['required', Rule::in(User::STATUS)],
            'alasan' => ['nullable', 'string', 'max:255'],
        ]);

        $service->ubahStatus($pengguna, $data['status'], $data['alasan'] ?? null);

        return $this->berhasil('Status pengguna diperbarui.');
    }

    public function resetDuaFaktor(User $pengguna, PenggunaService $service): JsonResponse|RedirectResponse
    {
        $this->authorize('update', $pengguna);

        $service->resetDuaFaktor($pengguna);

        return $this->berhasil('2FA pengguna direset. Pengguna wajib mendaftar ulang.');
    }

    public function putuskanGoogle(User $pengguna, PenggunaService $service): JsonResponse|RedirectResponse
    {
        $this->authorize('update', $pengguna);

        $jumlah = $service->putuskanGoogle($pengguna);

        return $this->berhasil(
            $jumlah > 0 ? 'Tautan Google diputuskan.' : 'Tidak ada tautan Google aktif.'
        );
    }

    /**
     * @return array<string, mixed>
     */
    protected function dataForm(?User $pengguna): array
    {
        return [
            'judul' => $pengguna === null ? 'Tambah Pengguna' : 'Ubah Pengguna',
            'deskripsi' => $pengguna === null
                ? 'Buat akun baru beserta peran dan penugasan fasilitas.'
                : 'Perbarui identitas, peran, penugasan, dan status akun.',
            'pengguna' => $pengguna,
            'aksi' => $pengguna === null
                ? route('pengguna.store')
                : route('pengguna.update', $pengguna),
            'metode' => $pengguna === null ? 'POST' : 'PUT',
            'peranTerpilih' => $pengguna?->getRoleNames()->all() ?? [],
            'fasilitasTerpilih' => $pengguna?->fasilitas->pluck('id')->all() ?? [],
            'daftarPeran' => PeranSeeder::PERAN,
            'cakupanPeran' => PeranSeeder::CAKUPAN,
            'daftarFasilitas' => Fasilitas::query()->orderBy('nama')->get(['id', 'nama', 'jenis']),
            'statusPilihan' => User::STATUS_LABEL,
        ];
    }

    /**
     * Query pengguna yang boleh dilihat sesuai cakupan fasilitas.
     *
     * @return Builder<User>
     */
    protected function queryTerlihat(User $pengguna): Builder
    {
        $query = User::query();

        if (FasilitasAccess::lintasFasilitas($pengguna)) {
            return $query;
        }

        $ids = FasilitasAccess::fasilitasIds($pengguna);

        if ($ids === []) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where(function (Builder $cakupan) use ($ids): void {
            $cakupan->whereIn('fasilitas_utama_id', $ids)
                ->orWhereHas('penugasanFasilitas', function (Builder $penugasan) use ($ids): void {
                    $penugasan->where('aktif', true)->whereIn('fasilitas_id', $ids);
                });
        });
    }
}
