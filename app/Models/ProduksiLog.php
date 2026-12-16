<?php

namespace App\Models;

use App\Enums\ProduksiStatus;
use Database\Factories\ProduksiLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'mesin_id', 'product_id', 'user_id', 'target_id', 'open_batch_id', 'production_date',
    'total_quantity', 'good_quantity', 'reject_quantity', 'notes', 'status', 'verified_by', 'verified_at',
])]
class ProduksiLog extends Model
{
    /** @use HasFactory<ProduksiLogFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'production_date' => 'date',
            'total_quantity' => 'integer',
            'good_quantity' => 'integer',
            'reject_quantity' => 'integer',
            'status' => ProduksiStatus::class,
            'verified_at' => 'datetime',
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
     * @return BelongsTo<ProsesOpen, $this>
     */
    public function openBatch(): BelongsTo
    {
        return $this->belongsTo(ProsesOpen::class, 'open_batch_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function operator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /**
     * @return BelongsTo<TargetProduksi, $this>
     */
    public function target(): BelongsTo
    {
        return $this->belongsTo(TargetProduksi::class, 'target_id');
    }
}
