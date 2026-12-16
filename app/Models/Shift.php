<?php

namespace App\Models;

use Database\Factories\ShiftFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'start_time', 'end_time', 'planned_duration_minutes'])]
class Shift extends Model
{
    /** @use HasFactory<ShiftFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'planned_duration_minutes' => 'integer',
        ];
    }

    /**
     * @return HasMany<TargetProduksi, $this>
     */
    public function targetProduksi(): HasMany
    {
        return $this->hasMany(TargetProduksi::class);
    }

    /**
     * @return HasMany<ProduksiLog, $this>
     */
    public function produksiLogs(): HasMany
    {
        return $this->hasMany(ProduksiLog::class);
    }

    /**
     * @return HasMany<DowntimeLog, $this>
     */
    public function downtimeLogs(): HasMany
    {
        return $this->hasMany(DowntimeLog::class);
    }
}
