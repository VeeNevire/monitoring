<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('stok_masuk')]
#[Fillable([
    'batch_code', 'product_id', 'user_id', 'received_date', 'quantity',
    'remaining_quantity', 'notes', 'audited_by', 'audited_at', 'audit_notes',
])]
class StokMasuk extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'received_date' => 'date',
            'quantity' => 'integer',
            'remaining_quantity' => 'integer',
            'audited_at' => 'datetime',
        ];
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
     * @return BelongsTo<User, $this>
     */
    public function auditor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'audited_by');
    }

    /**
     * @return HasMany<ProsesJig, $this>
     */
    public function prosesJigs(): HasMany
    {
        return $this->hasMany(ProsesJig::class, 'stok_masuk_id');
    }
}
