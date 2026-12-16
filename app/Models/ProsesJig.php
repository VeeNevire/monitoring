<?php

namespace App\Models;

use App\Enums\GerekStage;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('proses_jigs')]
#[Fillable([
    'jig_code', 'stok_masuk_id', 'product_id', 'mesin_id', 'user_id', 'open_batch_id',
    'stay_quantity', 'stage', 'acl_started_at', 'acl_completed_at', 'gerek_completed_at', 'notes',
])]
class ProsesJig extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'stay_quantity' => 'integer',
            'stage' => GerekStage::class,
            'acl_started_at' => 'datetime',
            'acl_completed_at' => 'datetime',
            'gerek_completed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<StokMasuk, $this>
     */
    public function stokMasuk(): BelongsTo
    {
        return $this->belongsTo(StokMasuk::class, 'stok_masuk_id');
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * @return BelongsTo<Mesin, $this>
     */
    public function mesin(): BelongsTo
    {
        return $this->belongsTo(Mesin::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function operator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return BelongsTo<ProsesOpen, $this>
     */
    public function openBatch(): BelongsTo
    {
        return $this->belongsTo(ProsesOpen::class, 'open_batch_id');
    }
}
