<?php

namespace App\Models;

use App\Enums\OpenStage;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Table('proses_opens')]
#[Fillable([
    'batch_code', 'mesin_id', 'product_id', 'user_id', 'stage', 'jig_count',
    'total_stay', 'temperature_celsius', 'good_quantity', 'reject_quantity',
    'started_at', 'completed_at', 'notes',
])]
class ProsesOpen extends Model
{
    public const MAX_JIGS = 6;

    public const TARGET_TEMPERATURE = 200;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'stage' => OpenStage::class,
            'jig_count' => 'integer',
            'total_stay' => 'integer',
            'temperature_celsius' => 'integer',
            'good_quantity' => 'integer',
            'reject_quantity' => 'integer',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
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
    public function operator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return HasMany<ProsesJig, $this>
     */
    public function jigs(): HasMany
    {
        return $this->hasMany(ProsesJig::class, 'open_batch_id');
    }

    /**
     * @return HasOne<ProduksiLog, $this>
     */
    public function produksiLog(): HasOne
    {
        return $this->hasOne(ProduksiLog::class, 'open_batch_id');
    }
}
