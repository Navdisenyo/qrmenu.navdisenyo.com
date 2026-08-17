<?php

namespace App\Http\Controllers\Admin;

use Exception;
use App\Models\Feedback;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;

class FeedbackController extends Controller
{
    /**
     * Display a listing of customer feedbacks filtered by branch access.
     */
    public function index(Request $request)
    {
        try {
            $user = Auth::user();
            $query = Feedback::query();

            // Filter by branch access if the user is not an Administrator
            if (!$user->hasRole(\App\Enums\Role::ADMIN)) {
                $branchIds = $user->assignedBranchIds();
                $query->whereIn('branch_id', $branchIds);
            } else {
                // Administrators can view all, or optionally filter by branch
                if ($request->filled('branch_id')) {
                    $query->where('branch_id', $request->branch_id);
                }
            }

            $orderColumn = $request->get('order_column') ?? 'id';
            $orderType   = $request->get('order_type') ?? 'desc';
            
            $paginate = $request->get('paginate', 1);
            $perPage = $request->get('per_page', 10);

            if ($paginate == 1) {
                $feedbacks = $query->orderBy($orderColumn, $orderType)->paginate($perPage);
            } else {
                $feedbacks = $query->orderBy($orderColumn, $orderType)->get();
            }

            return response()->json([
                'status' => true,
                'data' => $feedbacks
            ]);
        } catch (Exception $exception) {
            return response()->json([
                'status' => false,
                'message' => $exception->getMessage()
            ], 422);
        }
    }
}
