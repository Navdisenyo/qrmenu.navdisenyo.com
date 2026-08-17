<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    use HasFactory;

    protected $table = 'payments';

    protected $fillable = [
        'uuid',
        'order_id',
        'branch_id',
        'payment_method',
        'amount',
        'transaction_no',
        'type',
        'status',
        'created_by',
    ];

    protected $casts = [
        'order_id'       => 'integer',
        'branch_id'      => 'integer',
        'payment_method' => 'integer',
        'amount'         => 'decimal:6',
        'created_by'     => 'integer',
    ];

    public function order(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
