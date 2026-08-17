<?php

namespace App\Models;

use App\Models\Scopes\BranchScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TableSession extends Model
{
    use HasFactory;

    protected $table = "table_sessions";

    protected $fillable = [
        'branch_id',
        'dining_table_id',
        'session_code',
        'status',
        'subtotal',
        'total_tax',
        'discount',
        'total',
        'paid_at',
        'creator_type',
        'creator_id'
    ];

    protected $casts = [
        'id' => 'integer',
        'branch_id' => 'integer',
        'dining_table_id' => 'integer',
        'session_code' => 'string',
        'status' => 'string',
        'subtotal' => 'decimal:6',
        'total_tax' => 'decimal:6',
        'discount' => 'decimal:6',
        'total' => 'decimal:6',
        'paid_at' => 'datetime',
        'creator_id' => 'integer',
    ];

    protected static function boot(): void
    {
        parent::boot();
        static::addGlobalScope(new BranchScope());
    }

    public function branch(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function diningTable(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(DiningTable::class, 'dining_table_id', 'id');
    }

    public function orderItems(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(OrderItem::class, 'table_session_id', 'id');
    }
}
