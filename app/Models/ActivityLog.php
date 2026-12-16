<?php

namespace App\Models;

use Database\Factories\ActivityLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'action', 'module', 'details', 'ip_address'])]
class ActivityLog extends Model
{
    /** @use HasFactory<ActivityLogFactory> */
    use HasFactory;

    /**
     * Log aktivitas hanya mencatat waktu dibuat.
     */
    public const UPDATED_AT = null;

    /**
     * Modul yang tercatat di audit trail.
     *
     * @var list<string>
     */
    public const MODULES = ['AUTH', 'MESIN', 'PRODUKSI', 'DOWNTIME', 'TARGET', 'USER'];

    /**
     * Aksi yang tercatat di audit trail.
     *
     * @var list<string>
     */
    public const ACTIONS = ['LOGIN', 'LOGOUT', 'CREATE', 'UPDATE', 'DELETE', 'VERIFY', 'RESOLVE'];

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Detail log yang sudah di-decode dari JSON.
     *
     * @return array<string, mixed>|string|null
     */
    public function decodedDetails(): array|string|null
    {
        if ($this->details === null || $this->details === '') {
            return null;
        }

        $decoded = json_decode($this->details, true);

        return is_array($decoded) ? $decoded : $this->details;
    }
}
