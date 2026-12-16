<?php

namespace App\Models;

use Database\Factories\TargetProduksiFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('target_produksi')]
#[Fillable([
    'mesin_id', 'product_id', 'target_date',
    'target_open_batches', 'jigs_per_batch', 'stay_per_jig', 'target_quantity', 'created_by',
])]
class TargetProduksi extends Model
{
    /** @use HasFactory<TargetProduksiFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'target_date' => 'date',
            'target_open_batches' => 'integer',
            'jigs_per_batch' => 'integer',
            'stay_per_jig' => 'integer',
            'target_quantity' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Mesin, $this>
     */
    public function mesin(): BelongsTo
    {
        return $this->belongsTo(Mesin::class);
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<ProduksiLog, $this>
     */
    public function produksiLogs(): HasMany
    {
        return $this->hasMany(ProduksiLog::class, 'target_id');
    }
}
