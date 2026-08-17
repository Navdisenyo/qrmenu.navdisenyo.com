<?php

namespace App\Http\Controllers\Admin;

use App\Models\PrintJob;
use App\Models\DefaultAccess;
use App\Events\PrintJobDispatched;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class PrintJobController extends AdminController
{
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Get print jobs with filtering and pagination.
     */
    public function index(Request $request)
    {
        $branchId = $request->query('branch_id');
        if (blank($branchId)) {
            $default = DefaultAccess::where(['user_id' => Auth::id(), 'name' => 'branch_id'])->first();
            $branchId = $default ? $default->default_id : Auth::user()->branch_id ?? 1;
        }

        $query = PrintJob::with('order')->where('branch_id', $branchId);

        if ($request->has('status') && !empty($request->status)) {
            $query->where('status', $request->status);
        }

        if ($request->has('type') && !empty($request->type)) {
            $query->where('type', $request->type);
        }

        $jobs = $query->orderBy('id', 'desc')->paginate(15);

        return response()->json([
            'status' => true,
            'data' => $jobs
        ]);
    }

    /**
     * Update job printing status (called by Node.js Agent).
     */
    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status'        => 'required|string|in:processing,printed,failed,retry',
            'error_message' => 'nullable|string',
            'token'         => 'required|string|size:64',
        ]);

        // Authentication of status call via token
        $agentExists = \App\Models\PrintAgent::where('token', $request->token)->exists();
        if (!$agentExists) {
            return response()->json([
                'status'  => false,
                'message' => 'Invalid or unauthorized agent token.'
            ], 401);
        }

        $job = PrintJob::findOrFail($id);

        if ($request->status === 'printed') {
            $job->markPrinted();
        } elseif ($request->status === 'failed') {
            $job->markFailed($request->error_message ?? 'Unknown printing error.');
        } elseif ($request->status === 'processing') {
            $job->markProcessing();
        }

        return response()->json([
            'status'  => true,
            'message' => 'Print job status updated successfully.',
            'data'    => $job
        ]);
    }

    /**
     * Retry a failed print job.
     */
    public function retry($id)
    {
        $job = PrintJob::findOrFail($id);
        
        $job->update([
            'status'        => PrintJob::STATUS_PENDING,
            'error_message' => null,
            'attempts'      => 0,
        ]);

        try {
            // Re-broadcast to WS immediately
            broadcast(new PrintJobDispatched($job));
        } catch (\Exception $e) {
            Log::error("Failed to re-broadcast PrintJobDispatched on retry: " . $e->getMessage());
        }

        return response()->json([
            'status'  => true,
            'message' => 'Print job queued for retry.',
            'data'    => $job
        ]);
    }
}
