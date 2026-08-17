<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Inventory extends Model
{
    use HasFactory;

    protected $table = 'inventories';

    protected $fillable = [
        'branch_id',
        'name',
        'sku',
        'unit',
        'stock_quantity',
        'alert_quantity',
        'cost_price',
        'purchase_price',
        'purchase_quantity',
        'supplier',
        'status',
    ];

    protected $casts = [
        'id'                => 'integer',
        'branch_id'         => 'integer',
        'name'              => 'string',
        'sku'               => 'string',
        'unit'              => 'string',
        'stock_quantity'    => 'decimal:2',
        'alert_quantity'    => 'decimal:2',
        'cost_price'        => 'decimal:2',
        'purchase_price'    => 'decimal:2',
        'purchase_quantity' => 'decimal:2',
        'supplier'          => 'string',
        'status'            => 'integer',
    ];

    public function branch(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function transactions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(InventoryTransaction::class);
    }

    public function wastages(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(InventoryWastage::class);
    }
}

