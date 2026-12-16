<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Support\Facades\Request;
use Throwable;

class ActivityLogger
{
    /**
     * Catat aktivitas pengguna ke audit trail. Kegagalan pencatatan tidak menggagalkan aksi utama.
     *
     * @param  array<string, mixed>|string|null  $details
     */
    public function log(?User $user, string $action, string $module, array|string|null $details = null): ?ActivityLog
    {
        try {
            return ActivityLog::create([
                'user_id' => $user?->id,
                'action' => $action,
                'module' => $module,
                'details' => is_array($details) ? json_encode($details, JSON_UNESCAPED_UNICODE) : $details,
                'ip_address' => Request::ip(),
            ]);
        } catch (Throwable $exception) {
            report($exception);

            return null;
        }
    }
}
