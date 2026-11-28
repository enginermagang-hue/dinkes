<?php

namespace App\Support\Audit;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

/**
 * Pencatatan jejak audit untuk perubahan master data sesuai PRD
 * bagian 8.12.3 fitur 8. Tabel audit_log bersifat append-only.
 */
class AuditTrail
{
    public static function catat(string $aksi, Model $model, ?array $dataLama = null): void
    {
        $pengguna = request()->user();

        AuditLog::query()->create([
            'user_id' => $pengguna?->getAuthIdentifier(),
            'aksi' => $aksi,
            'entitas' => $model->getTable(),
            'entitas_id' => (int) $model->getKey(),
            'data_lama' => $dataLama,
            'data_baru' => $aksi === AuditLog::AKSI_DELETE ? null : $model->fresh()?->toArray(),
            'ip_address' => request()->ip(),
            'user_agent' => (string) request()->userAgent(),
        ]);
    }
}
