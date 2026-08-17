<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InventoryWastage extends Model
{
    use HasFactory;

    protected $table = 'inventory_wastages';

    protected $fillable = [
        'branch_id',
        'inventory_id',
        'quantity',
        'unit',
        'reason',
        'note',
        'cost_amount',
        'created_by',
    ];

    protected $casts = [
        'id'           => 'integer',
        'branch_id'    => 'integer',
        'inventory_id' => 'integer',
        'quantity'     => 'decimal:2',
        'cost_amount'  => 'decimal:2',
        'created_by'   => 'integer',
    ];

    public function branch(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function inventory(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Inventory::class);
    }

    public function createdBy(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
