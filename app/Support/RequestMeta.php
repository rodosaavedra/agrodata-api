<?php

namespace App\Support;

use Illuminate\Http\Request;

class RequestMeta
{
    /** Hashes (nunca valores crudos) de IP y dispositivo para detectar cuentas múltiples. */
    public static function from(Request $request): array
    {
        $device = $request->header('X-Device-Id');

        return [
            'ip_hash' => hash('sha256', $request->ip().config('app.key')),
            'device_hash' => $device ? hash('sha256', $device.config('app.key')) : null,
        ];
    }
}
