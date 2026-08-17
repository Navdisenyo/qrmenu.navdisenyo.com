<?php

namespace App\Models;

use App\Models\Scopes\BranchScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OrderAuditLog extends Model
{
    use HasFactory;

    protected $table = 'order_audit_logs';

    protected $fillable = [
        'branch_id',
        'user_id',
        'order_id',
        'table_session_id',
        'order_item_id',
        'action_type',
        'old_value',
        'new_value',
        'reason'
    ];

    protected $casts = [
        'old_value' => 'array',
        'new_value' => 'array',
    ];

    protected static function boot(): void
    {
        parent::boot();
        static::addGlobalScope(new BranchScope());
    }

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function tableSession()
    {
        return $this->belongsTo(TableSession::class);
    }

    public function orderItem()
    {
        return $this->belongsTo(OrderItem::class);
    }
}
