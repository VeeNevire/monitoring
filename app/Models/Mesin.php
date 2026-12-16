<?php

namespace App\Models;

use App\Enums\DowntimeStatus;
use App\Enums\MachineProcessType;
use App\Enums\MachineStatus;
use Database\Factories\MesinFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('mesin')]
#[Fillable(['code', 'name', 'process_type', 'status', 'capacity_per_hour'])]
class Mesin extends Model
{
    /** @use HasFactory<MesinFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'process_type' => MachineProcessType::class,
            'status' => MachineStatus::class,
            'capacity_per_hour' => 'integer',
        ];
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

    /**
     * @return HasMany<DowntimeLog, $this>
     */
    public function openDowntimeLogs(): HasMany
    {
        return $this->hasMany(DowntimeLog::class)->where('status', DowntimeStatus::Open);
    }

    /**
     * @return HasMany<MaintenanceLog, $this>
     */
    public function maintenanceLogs(): HasMany
    {
        return $this->hasMany(MaintenanceLog::class);
    }

    /**
     * @return HasMany<TargetProduksi, $this>
     */
    public function targetProduksi(): HasMany
    {
        return $this->hasMany(TargetProduksi::class);
    }
}
