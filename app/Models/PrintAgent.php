<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class PrintAgent extends Model
{
    protected $table = 'print_agents';

    protected $fillable = [
        'branch_id', 'name', 'token', 'agent_version',
        'status', 'ip_address', 'hostname', 'printer_list', 'last_seen_at',
    ];

    protected $casts = [
        'printer_list' => 'array',
        'last_seen_at' => 'datetime',
    ];

    // ─── Relationships ────────────────────────────────────────────────────────

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function printJobs(): HasMany
    {
        return $this->hasMany(PrintJob::class, 'branch_id', 'branch_id');
    }

    // ─── Helpers ──────────────────────────────────────────────────────────────

    public static function generateToken(): string
    {
        return bin2hex(random_bytes(32)); // 64-char hex
    }

    public function isOnline(): bool
    {
        return $this->status === 'online'
            && $this->last_seen_at
            && $this->last_seen_at->diffInSeconds(now()) < 30;
    }

    public function markOnline(string $ip = null, string $hostname = null): void
    {
        $this->update([
            'status'       => 'online',
            'ip_address'   => $ip ?? $this->ip_address,
            'hostname'     => $hostname ?? $this->hostname,
            'last_seen_at' => now(),
        ]);
    }

    public function markOffline(): void
    {
        $this->update(['status' => 'offline']);
    }
}
