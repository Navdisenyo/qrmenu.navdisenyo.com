<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PrintJob extends Model
{
    protected $table = 'print_jobs';

    protected $fillable = [
        'branch_id', 'order_id', 'type', 'printer_role',
        'payload', 'status', 'error_message', 'attempts', 'printed_at',
    ];

    protected $casts = [
        'payload'    => 'array',
        'printed_at' => 'datetime',
        'attempts'   => 'integer',
    ];

    // ─── Status constants ─────────────────────────────────────────────────────

    const STATUS_PENDING    = 'pending';
    const STATUS_PROCESSING = 'processing';
    const STATUS_PRINTED    = 'printed';
    const STATUS_FAILED     = 'failed';
    const STATUS_RETRY      = 'retry';

    const TYPE_INVOICE = 'invoice';
    const TYPE_KOT     = 'kot';
    const TYPE_BAR     = 'bar';

    // ─── Relationships ────────────────────────────────────────────────────────

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    // ─── Scopes ───────────────────────────────────────────────────────────────

    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function scopeFailed($query)
    {
        return $query->where('status', self::STATUS_FAILED);
    }

    public function scopeForBranch($query, int $branchId)
    {
        return $query->where('branch_id', $branchId);
    }

    // ─── Helpers ──────────────────────────────────────────────────────────────

    public function markProcessing(): void
    {
        $this->update(['status' => self::STATUS_PROCESSING, 'attempts' => $this->attempts + 1]);
    }

    public function markPrinted(): void
    {
        $this->update(['status' => self::STATUS_PRINTED, 'printed_at' => now()]);
    }

    public function markFailed(string $error): void
    {
        $status = $this->attempts >= 5 ? self::STATUS_FAILED : self::STATUS_RETRY;
        $this->update(['status' => $status, 'error_message' => $error]);
    }
}
