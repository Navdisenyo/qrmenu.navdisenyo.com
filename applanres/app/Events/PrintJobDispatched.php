<?php

namespace App\Events;

use App\Models\PrintJob;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Fired immediately after a PrintJob is created.
 * Broadcasts on the branch channel so the Print Agent picks it up instantly.
 */
class PrintJobDispatched implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public array $job;

    public function __construct(PrintJob $printJob)
    {
        // Send only the fields the agent needs — not the full Eloquent model
        $this->job = [
            'id'           => $printJob->id,
            'branch_id'    => $printJob->branch_id,
            'order_id'     => $printJob->order_id,
            'type'         => $printJob->type,
            'printer_role' => $printJob->printer_role,
            'payload'      => $printJob->payload,
            'created_at'   => $printJob->created_at->toIso8601String(),
        ];
    }

    /**
     * Broadcast on the branch-specific public channel.
     * The Print Agent subscribes to this channel using its branch token.
     */
    public function broadcastOn(): Channel
    {
        return new Channel('branch.' . $this->job['branch_id']);
    }

    public function broadcastAs(): string
    {
        return 'print.job.dispatched';
    }
}
