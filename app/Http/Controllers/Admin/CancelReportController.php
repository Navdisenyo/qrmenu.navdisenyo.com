<?php

namespace App\Http\Controllers\Admin;

use Exception;
use App\Models\OrderAuditLog;
use App\Http\Requests\PaginateRequest;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use App\Http\Resources\CancelReportResource;

class CancelReportController extends AdminController implements HasMiddleware
{
    public function __construct()
    {
        parent::__construct();
    }

    public static function middleware(): array
    {
        return [
            // Standard middleware. Any employee like admin, manager, staff, etc. who has general permission or we can use default authenticated access.
            new Middleware('auth:sanctum'),
        ];
    }

    public function index(PaginateRequest $request)
    {
        try {
            $query = $this->buildQuery($request);

            $reports = $query->paginate($request->get('per_page', 10));

            return response()->json([
                'data' => CancelReportResource::collection($reports->items()),
                'meta' => [
                    'current_page' => $reports->currentPage(),
                    'last_page' => $reports->lastPage(),
                    'per_page' => $reports->perPage(),
                    'total' => $reports->total(),
                ]
            ]);
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    private function buildQuery($request)
    {
        $query = OrderAuditLog::with(['branch', 'user', 'order', 'tableSession.diningTable'])
            ->whereIn('action_type', ['item_removed', 'qty_changed']);

        if ($request->filled('branch_id')) {
            $query->where('order_audit_logs.branch_id', $request->branch_id);
        } else if (auth()->check() && (int) auth()->user()->branch_id > 0) {
            $query->where('order_audit_logs.branch_id', auth()->user()->branch_id);
        }

        if ($request->filled('from_date') && $request->filled('to_date')) {
            $query->whereDate('order_audit_logs.created_at', '>=', $request->from_date)
                ->whereDate('order_audit_logs.created_at', '<=', $request->to_date);
        }

        if ($request->filled('reason')) {
            $reason = $request->reason;
            $query->where('order_audit_logs.reason', 'like', "%{$reason}%");
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('order_audit_logs.reason', 'like', "%{$search}%")
                  ->orWhereHas('order', function($oq) use ($search) {
                      $oq->where('order_serial_no', 'like', "%{$search}%");
                  });
            });
        }

        return $query->orderBy('order_audit_logs.created_at', 'desc');
    }
}
