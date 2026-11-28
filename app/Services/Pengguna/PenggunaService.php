<?php

namespace App\Services\Pengguna;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\Auth\GoogleAuthService;
use App\Support\Audit\AuditTrail;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Pengelolaan akun pengguna: identitas, peran, penugasan fasilitas,
 * status akun, 2FA, dan tautan Google. Setiap perubahan kritis dicatat
 * pada audit log sesuai PRD 8.9.3 dan 8.9.5.
 */
class PenggunaService
{
    public function __construct(protected GoogleAuthService $google) {}

    /**
     * @param  array{name: string, username: string, email: string, password: string, status: string, fasilitas_utama_id?: int|null, peran: array<int, string>, fasilitas?: array<int, int>}  $data
     */
    public function buat(array $data): User
    {
        return DB::transaction(function () use ($data): User {
            $pengguna = User::query()->create([
                'name' => $data['name'],
                'username' => $data['username'],
                'email' => mb_strtolower(trim($data['email'])),
                'password' => $data['password'],
                'status' => $data['status'],
                'fasilitas_utama_id' => $data['fasilitas_utama_id'] ?? null,
                'email_verified_at' => now(),
            ]);

            $pengguna->syncRoles($data['peran']);
            $fasilitasBaru = $this->sinkronFasilitas($pengguna, $data);

            AuditTrail::catat(AuditLog::AKSI_CREATE, $pengguna);
            $this->catatAkses($pengguna, [], $data['peran'], [], $fasilitasBaru);

            return $pengguna->fresh(['roles', 'fasilitasUtama', 'fasilitas']);
        });
    }

    /**
     * @param  array{name: string, username: string, email: string, password?: string|null, status: string, fasilitas_utama_id?: int|null, peran: array<int, string>, fasilitas?: array<int, int>}  $data
     */
    public function perbarui(User $pengguna, array $data): User
    {
        return DB::transaction(function () use ($pengguna, $data): User {
            $peranLama = $pengguna->getRoleNames()->all();
            $fasilitasLama = $this->idFasilitasTersimpan($pengguna);
            $lama = $pengguna->load('roles', 'fasilitas')->toArray();

            if ($pengguna->is(request()->user()) && $data['status'] !== User::STATUS_AKTIF) {
                throw ValidationException::withMessages([
                    'status' => 'Anda tidak dapat menonaktifkan atau mengunci akun sendiri.',
                ]);
            }

            if ($pengguna->status !== $data['status'] && $data['status'] !== User::STATUS_AKTIF) {
                $this->pastikanBukanAdminTerakhir($pengguna);
            }

            $this->pastikanAdminTerakhir($pengguna, $data['peran']);

            $atribut = [
                'name' => $data['name'],
                'username' => $data['username'],
                'email' => mb_strtolower(trim($data['email'])),
                'status' => $data['status'],
                'fasilitas_utama_id' => $data['fasilitas_utama_id'] ?? null,
            ];

            if (filled($data['password'] ?? null)) {
                $atribut['password'] = $data['password'];
            }

            $pengguna->update($atribut);
            $pengguna->syncRoles($data['peran']);
            $fasilitasBaru = $this->sinkronFasilitas($pengguna, $data);

            AuditTrail::catat(AuditLog::AKSI_UPDATE, $pengguna, $lama);
            $this->catatAkses($pengguna, $peranLama, $data['peran'], $fasilitasLama, $fasilitasBaru);

            return $pengguna->fresh(['roles', 'fasilitasUtama', 'fasilitas']);
        });
    }

    public function ubahStatus(User $pengguna, string $status, ?string $alasan = null): User
    {
        if ($pengguna->is(request()->user()) && $status !== User::STATUS_AKTIF) {
            throw ValidationException::withMessages([
                'status' => 'Anda tidak dapat menonaktifkan atau mengunci akun sendiri.',
            ]);
        }

        if ($pengguna->status === $status) {
            return $pengguna;
        }

        if ($status !== User::STATUS_AKTIF) {
            $this->pastikanBukanAdminTerakhir($pengguna);
        }

        $lama = ['status' => $pengguna->status];
        $pengguna->forceFill(['status' => $status])->save();

        $this->catatAudit('pengguna_status', (int) $pengguna->id, $lama, [
            'status' => $status,
            'alasan' => $alasan,
        ]);

        return $pengguna;
    }

    public function resetDuaFaktor(User $pengguna): User
    {
        $lama = ['two_factor_aktif' => $pengguna->two_factor_aktif];

        $pengguna->forceFill([
            'two_factor_secret' => null,
            'two_factor_aktif' => false,
        ])->save();

        AuditTrail::catat(AuditLog::AKSI_UPDATE, $pengguna, $lama);

        return $pengguna;
    }

    public function putuskanGoogle(User $pengguna): int
    {
        $jumlah = $this->google->lepasTautan($pengguna);

        if ($jumlah > 0) {
            $this->catatAudit('pengguna_google', (int) $pengguna->id, [
                'terhubung' => true,
            ], [
                'terhubung' => false,
                'jumlah_tautan' => $jumlah,
            ]);
        }

        return $jumlah;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<int, int>
     */
    protected function sinkronFasilitas(User $pengguna, array $data): array
    {
        $ids = $this->idFasilitas($data);

        $pengguna->fasilitas()->sync(
            collect($ids)
                ->mapWithKeys(fn (int $id): array => [$id => ['aktif' => true]])
                ->all()
        );

        return $ids;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<int, int>
     */
    protected function idFasilitas(array $data): array
    {
        return collect($data['fasilitas'] ?? [])
            ->push($data['fasilitas_utama_id'] ?? null)
            ->filter(fn ($id): bool => $id !== null && $id !== '')
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->sort()
            ->values()
            ->all();
    }

    /**
     * @return array<int, int>
     */
    protected function idFasilitasTersimpan(User $pengguna): array
    {
        return $pengguna->fasilitas()
            ->pluck('fasilitas_id')
            ->map(fn ($id): int => (int) $id)
            ->sort()
            ->values()
            ->all();
    }

    /**
     * @param  array<int, string>  $peranLama
     * @param  array<int, string>  $peranBaru
     * @param  array<int, int>  $fasilitasLama
     * @param  array<int, int>  $fasilitasBaru
     */
    protected function catatAkses(
        User $pengguna,
        array $peranLama,
        array $peranBaru,
        array $fasilitasLama,
        array $fasilitasBaru,
    ): void {
        $peranLama = $this->rapikan($peranLama);
        $peranBaru = $this->rapikan($peranBaru);

        if ($peranLama !== $peranBaru) {
            $this->catatAudit('pengguna_peran', (int) $pengguna->id, [
                'peran' => $peranLama,
            ], [
                'peran' => $peranBaru,
            ]);
        }

        if ($fasilitasLama !== $fasilitasBaru) {
            $this->catatAudit('pengguna_fasilitas', (int) $pengguna->id, [
                'fasilitas' => $fasilitasLama,
            ], [
                'fasilitas' => $fasilitasBaru,
            ]);
        }
    }

    /**
     * @param  array<int, string>  $nilai
     * @return array<int, string>
     */
    protected function rapikan(array $nilai): array
    {
        $nilai = array_values(array_unique($nilai));
        sort($nilai);

        return $nilai;
    }

    /**
     * @param  array<int, string>  $peranBaru
     */
    protected function pastikanAdminTerakhir(User $pengguna, array $peranBaru): void
    {
        $peranLama = $pengguna->getRoleNames()->all();

        if (! in_array('ADMIN_DINKES', $peranLama, true) || in_array('ADMIN_DINKES', $peranBaru, true)) {
            return;
        }

        if ($pengguna->status !== User::STATUS_AKTIF) {
            return;
        }

        $adaAdminLain = User::query()
            ->role('ADMIN_DINKES')
            ->where('status', User::STATUS_AKTIF)
            ->whereKeyNot($pengguna->id)
            ->exists();

        if (! $adaAdminLain) {
            throw ValidationException::withMessages([
                'peran' => 'Administrator aktif terakhir harus tetap memiliki peran Administrator Dinas.',
            ]);
        }
    }

    protected function pastikanBukanAdminTerakhir(User $pengguna): void
    {
        if (! $pengguna->hasRole('ADMIN_DINKES')) {
            return;
        }

        $adaAdminLain = User::query()
            ->role('ADMIN_DINKES')
            ->where('status', User::STATUS_AKTIF)
            ->whereKeyNot($pengguna->id)
            ->exists();

        if (! $adaAdminLain) {
            throw ValidationException::withMessages([
                'status' => 'Administrator aktif terakhir tidak dapat dikunci atau dinonaktifkan.',
            ]);
        }
    }

    /**
     * @param  array<string, mixed>|null  $lama
     * @param  array<string, mixed>|null  $baru
     */
    protected function catatAudit(string $entitas, int $entitasId, ?array $lama, ?array $baru): void
    {
        AuditLog::query()->create([
            'user_id' => request()->user()?->getAuthIdentifier(),
            'aksi' => AuditLog::AKSI_UPDATE,
            'entitas' => $entitas,
            'entitas_id' => $entitasId,
            'data_lama' => $lama,
            'data_baru' => $baru,
            'ip_address' => request()->ip(),
            'user_agent' => substr((string) request()->userAgent(), 0, 255),
        ]);
    }
}
