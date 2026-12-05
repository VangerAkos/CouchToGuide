<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Records who did what in the admin workspace (refunds, payouts, roles, suspensions …). */
class AuditLog
{
    public static function record(User $admin, string $action, ?string $targetType = null, ?int $targetId = null, array $details = []): void
    {
        DB::table('admin_audit_logs')->insert([
            'admin_id'    => $admin->id,
            'action'      => $action,
            'target_type' => $targetType,
            'target_id'   => $targetId,
            'details'     => $details === [] ? null : json_encode($details),
            'ip_address'  => request()->ip(),
            'created_at'  => now(),
        ]);
    }
}
