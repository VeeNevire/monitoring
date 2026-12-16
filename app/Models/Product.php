<?php

namespace App\Models;

use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['sku', 'name', 'cycle_time', 'description'])]
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'cycle_time' => 'float',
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
}
