<?php

namespace App\Support;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/** Registro en audit_logs (quién cambió qué y cuándo). Si ya tienes un helper propio, reemplaza este. */
class Audit
{
    public static function log(string $action, ?Model $model = null, ?array $old = null, ?array $new = null): void
    {
        DB::table('audit_logs')->insert([
            'user_id' => request()->user()?->id,
            'action' => $action,
            'auditable_type' => $model?->getMorphClass(),
            'auditable_id' => $model?->getKey(),
            'old_values' => $old ? json_encode($old) : null,
            'new_values' => $new ? json_encode($new) : null,
            'created_at' => now(),
        ]);
    }
}
