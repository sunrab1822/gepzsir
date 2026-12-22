<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Part extends Model
{
    use HasFactory;

    protected $fillable = [
        'item_number', 'name', 'category', 'type', 'unit', 'unit_price',
        'currency', 'partner_id', 'stock', 'on_order_qty', 'reorder_level',
        'stock_controlled', 'not_orderable', 'storage_location', 'image', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'unit_price' => 'decimal:2',
            'stock' => 'decimal:2',
            'on_order_qty' => 'decimal:2',
            'reorder_level' => 'decimal:2',
            'stock_controlled' => 'boolean',
            'not_orderable' => 'boolean',
        ];
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    /** Rendelendő: kontrollált és a készlet az újrarendelési szint alatt van. */
    public function getNeedsReorderAttribute(): bool
    {
        return $this->stock_controlled && $this->stock < $this->reorder_level;
    }
}
