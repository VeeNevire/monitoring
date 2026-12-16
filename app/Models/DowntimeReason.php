<?php

namespace App\Models;

use Database\Factories\DowntimeReasonFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['code', 'category', 'description'])]
class DowntimeReason extends Model
{
    /** @use HasFactory<DowntimeReasonFactory> */
    use HasFactory;

    /**
     * Kategori standar penyebab downtime.
     *
     * @var list<string>
     */
    public const CATEGORIES = [
        'Breakdown',
        'Setup / Mold Change',
        'Maintenance',
        'Material Shortage',
        'Operator Delay',
        'Quality Adjustment',
    ];

    /**
     * @return HasMany<DowntimeLog, $this>
     */
    public function downtimeLogs(): HasMany
    {
        return $this->hasMany(DowntimeLog::class, 'reason_id');
    }
}
