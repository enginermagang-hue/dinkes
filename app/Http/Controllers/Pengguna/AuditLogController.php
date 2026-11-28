<?php

namespace App\Http\Controllers\Pengguna;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Master\Concerns\MengelolaMaster;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\Database\DatabaseCompat;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AuditLogController extends Controller
{
    use MengelolaMaster;

    public function index(Request $request): View|JsonResponse
    {
        $daftar = $this->query($request)
            ->with('user:id,name,username')
            ->latest('id')
            ->paginate($this->perHalaman())
            ->withQueryString();

        if (($balasan = $this->balasIndex($request, 'audit._baris', $daftar)) !== null) {
            return $balasan;
        }

        return view('audit.index', [
            'judul' => 'Audit Log',
            'deskripsi' => 'Login, logout, dan aksi kritis. Catatan tidak dapat diubah.',
            'daftar' => $daftar,
            'penggunaPilihan' => User::query()->orderBy('name')->get(['id', 'name', 'username']),
            'aksiPilihan' => $this->aksiPilihan(),
            'entitasPilihan' => AuditLog::query()
                ->select('entitas')
                ->distinct()
                ->orderBy('entitas')
                ->pluck('entitas'),
            'penggunaId' => $request->integer('pengguna_id') ?: null,
            'aksi' => $this->aksiTerpilih($request),
            'entitas' => $request->string('entitas')->toString(),
            'cari' => trim($request->string('cari')->toString()),
        ]);
    }

    public function unduh(Request $request): StreamedResponse
    {
        abort_unless($request->user()->can('laporan.ekspor'), 403);

        $query = $this->query($request)
            ->with('user:id,name,username')
            ->latest('id');

        $namaBerkas = 'audit-log-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($query): void {
            $keluaran = fopen('php://output', 'w');

            fwrite($keluaran, "\xEF\xBB\xBF");

            fputcsv($keluaran, [
                'Waktu',
                'Pengguna',
                'Aksi',
                'Entitas',
                'Entitas ID',
                'Ringkasan',
                'IP',
            ], ',', '"', '');

            $query->chunk(500, function ($baris) use ($keluaran): void {
                foreach ($baris as $log) {
                    fputcsv($keluaran, [
                        $log->created_at?->format('Y-m-d H:i:s'),
                        $log->user?->username ?? 'Sistem',
                        $log->labelAksi(),
                        $log->entitas,
                        $log->entitas_id,
                        $log->ringkasan(),
                        $log->ip_address,
                    ], ',', '"', '');
                }
            });

            fclose($keluaran);
        }, $namaBerkas, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @return Builder<AuditLog>
     */
    protected function query(Request $request): Builder
    {
        $query = AuditLog::query();

        if (($penggunaId = $request->integer('pengguna_id') ?: null) !== null) {
            $query->where('user_id', $penggunaId);
        }

        $aksi = $this->aksiTerpilih($request);

        if ($aksi !== '') {
            $query->where('aksi', $aksi);
        }

        $entitas = $request->string('entitas')->toString();

        if ($entitas !== '') {
            $query->where('entitas', $entitas);
        }

        $cari = trim($request->string('cari')->toString());

        if ($cari !== '') {
            $query->where(function (Builder $pencarian) use ($cari): void {
                DatabaseCompat::likeSearch($pencarian, ['entitas', 'ip_address'], $cari);

                $pencarian->orWhereHas('user', function (Builder $pengguna) use ($cari): void {
                    DatabaseCompat::likeSearch($pengguna, ['name', 'username', 'email'], $cari);
                });
            });
        }

        return $query;
    }

    protected function aksiTerpilih(Request $request): string
    {
        $aksi = $request->string('aksi')->toString();

        return array_key_exists($aksi, $this->aksiPilihan()) ? $aksi : '';
    }

    /**
     * @return array<string, string>
     */
    protected function aksiPilihan(): array
    {
        return [
            AuditLog::AKSI_LOGIN => 'Login',
            AuditLog::AKSI_LOGOUT => 'Logout',
            AuditLog::AKSI_CREATE => 'Create',
            AuditLog::AKSI_UPDATE => 'Update',
            AuditLog::AKSI_DELETE => 'Delete',
            AuditLog::AKSI_EXPORT => 'Export',
        ];
    }
}
