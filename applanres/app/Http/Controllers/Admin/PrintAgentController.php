<?php

namespace App\Http\Controllers\Admin;

use App\Models\PrintAgent;
use App\Models\DefaultAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class PrintAgentController extends AdminController
{
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Get agents for a branch (admin/manager dashboard).
     */
    public function index(Request $request)
    {
        $branchId = $request->query('branch_id');
        if (blank($branchId)) {
            $default = DefaultAccess::where(['user_id' => Auth::id(), 'name' => 'branch_id'])->first();
            $branchId = $default ? $default->default_id : Auth::user()->branch_id ?? 1;
        }

        $agents = PrintAgent::where('branch_id', $branchId)->get();

        return response()->json([
            'status' => true,
            'data' => $agents
        ]);
    }

    /**
     * Register or update a Print Agent.
     */
    public function register(Request $request)
    {
        $request->validate([
            'branch_id'     => 'required|integer',
            'name'          => 'required|string|max:255',
            'agent_version' => 'nullable|string',
            'ip_address'    => 'nullable|string',
            'hostname'      => 'nullable|string',
            'token'         => 'nullable|string|size:64',
        ]);

        $token = $request->token;

        if (empty($token)) {
            // Generate a fresh unique token for this new agent setup
            $token = PrintAgent::generateToken();
        }

        // Register or update based on branch + name + token combo
        $agent = PrintAgent::updateOrCreate(
            ['token' => $token],
            [
                'branch_id'     => $request->branch_id,
                'name'          => $request->name,
                'agent_version' => $request->agent_version,
                'ip_address'    => $request->ip_address,
                'hostname'      => $request->hostname,
                'status'        => 'online',
                'last_seen_at'  => now(),
            ]
        );

        return response()->json([
            'status'  => true,
            'message' => 'Agent registered successfully.',
            'data'    => [
                'id'            => $agent->id,
                'branch_id'     => $agent->branch_id,
                'name'          => $agent->name,
                'token'         => $agent->token,
                'status'        => $agent->status,
                'last_seen_at'  => $agent->last_seen_at->toIso8601String(),
            ]
        ]);
    }

    /**
     * Heartbeat from the background Node.js agent to keep status active.
     */
    public function heartbeat(Request $request)
    {
        $request->validate([
            'token'        => 'required|string|size:64',
            'ip_address'   => 'nullable|string',
            'hostname'     => 'nullable|string',
            'printer_list' => 'nullable|array',
        ]);

        $agent = PrintAgent::where('token', $request->token)->first();
        if (!$agent) {
            return response()->json([
                'status'  => false,
                'message' => 'Invalid or unauthorized agent token.'
            ], 401);
        }

        $agent->update([
            'status'       => 'online',
            'ip_address'   => $request->ip_address ?? $agent->ip_address,
            'hostname'     => $request->hostname ?? $agent->hostname,
            'printer_list' => $request->printer_list ?? $agent->printer_list,
            'last_seen_at' => now(),
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Heartbeat received successfully.'
        ]);
    }

    /**
     * Delete/deregister an agent.
     */
    public function destroy($id)
    {
        $agent = PrintAgent::findOrFail($id);
        $agent->delete();

        return response()->json([
            'status'  => true,
            'message' => 'Agent deregistered successfully.'
        ]);
    }
}
