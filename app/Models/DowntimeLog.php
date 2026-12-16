<?php

namespace App\Models;

use App\Enums\DowntimeStatus;
use Database\Factories\DowntimeLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'mesin_id', 'shift_id', 'reason_id', 'user_id', 'start_time', 'end_time',
    'duration_minutes', 'action_taken', 'status', 'resolved_by',
])]
class DowntimeLog extends Model
{
    /** @use HasFactory<DowntimeLogFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_time' => 'datetime',
            'end_time' => 'datetime',
            'duration_minutes' => 'integer',
            'status' => DowntimeStatus::class,
        ];
    }

    /**
     * Durasi downtime dalam menit; untuk downtime terbuka dihitung sampai sekarang.
     */
    public function elapsedMinutes(): int
    {
        if ($this->duration_minutes !== null) {
            return $this->duration_minutes;
        }

        return max(0, (int) floor($this->start_time->diffInMinutes($this->end_time ?? now())));
    }

    /**
     * @return BelongsTo<Mesin, $this>
     */
    public function mesin(): BelongsTo
    {
        return $this->belongsTo(Mesin::class);
    }

    /**
     * @return BelongsTo<Shift, $this>
     */
    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    /**
     * @return BelongsTo<DowntimeReason, $this>
     */
    public function reason(): BelongsTo
    {
        return $this->belongsTo(DowntimeReason::class, 'reason_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }
}
