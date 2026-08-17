<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class InventoryTransaction extends Model
{
    use HasFactory;

    protected $table = 'inventory_transactions';

    protected $fillable = [
        'inventory_id',
        'branch_id',
        'user_id',
        'movement_type',
        'quantity',
        'previous_stock',
        'current_stock',
        'note',
    ];

    protected $casts = [
        'id'             => 'integer',
        'inventory_id'   => 'integer',
        'branch_id'      => 'integer',
        'user_id'        => 'integer',
        'movement_type'  => 'string',
        'quantity'       => 'decimal:2',
        'previous_stock' => 'decimal:2',
        'current_stock'  => 'decimal:2',
        'note'           => 'string',
    ];

    public function inventory(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Inventory::class);
    }

    public function user(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

