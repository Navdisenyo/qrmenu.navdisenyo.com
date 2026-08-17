<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ItemRecipe extends Model
{
    protected $table = 'item_recipes';

    protected $fillable = [
        'item_id',
        'item_variation_id',
        'inventory_id',
        'quantity',
        'unit'
    ];

    protected $casts = [
        'id' => 'integer',
        'item_id' => 'integer',
        'item_variation_id' => 'integer',
        'inventory_id' => 'integer',
        'quantity' => 'decimal:4',
        'unit' => 'string'
    ];

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function variation(): BelongsTo
    {
        return $this->belongsTo(ItemVariation::class, 'item_variation_id');
    }

    public function inventory(): BelongsTo
    {
        return $this->belongsTo(Inventory::class);
    }
}
