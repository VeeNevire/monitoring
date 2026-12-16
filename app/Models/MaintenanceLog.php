<?php

namespace App\Models;

use App\Enums\MaintenanceType;
use Database\Factories\MaintenanceLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['mesin_id', 'maintenance_type', 'description', 'start_time', 'end_time', 'cost', 'performed_by'])]
class MaintenanceLog extends Model
{
    /** @use HasFactory<MaintenanceLogFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'maintenance_type' => MaintenanceType::class,
            'start_time' => 'datetime',
            'end_time' => 'datetime',
            'cost' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<Mesin, $this>
     */
    public function mesin(): BelongsTo
    {
        return $this->belongsTo(Mesin::class);
    }
}
