<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SplitPayment extends Model
{
    use HasFactory;

    protected $table = 'split_payments';

    protected $fillable = [
        'order_id',
        'payment_method',
        'amount',
    ];

    protected $casts = [
        'order_id'       => 'integer',
        'payment_method' => 'integer',
        'amount'         => 'decimal:6',
    ];

    public function order(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
