<?php

namespace App\Http\Controllers\Admin;

use Exception;
use App\Models\InventoryWastage;
use App\Http\Requests\PaginateRequest;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use App\Exports\WastageReportExport;
use Maatwebsite\Excel\Facades\Excel;

class WastageReportController extends AdminController implements HasMiddleware
{
    public function __construct()
    {
        parent::__construct();
    }

    public static function middleware(): array
    {
        return [
            new Middleware('permission:inventory_wastage_report', only: ['index', 'export']),
        ];
    }

    public function index(PaginateRequest $request)
    {
        try {
            $query = $this->buildQuery($request);

            // Calculate aggregations before pagination
            $totals = (clone $query)->select(
                DB::raw('SUM(quantity) as total_quantity'),
                DB::raw('SUM(cost_amount) as total_cost')
            )->first();

            $reports = $query->paginate($request->get('per_page', 10));

            return response()->json([
                'data' => \App\Http\Resources\InventoryWastageResource::collection($reports->items()),
                'meta' => [
                    'current_page' => $reports->currentPage(),
                    'last_page' => $reports->lastPage(),
                    'per_page' => $reports->perPage(),
                    'total' => $reports->total(),
                    'total_quantity' => (float) $totals->total_quantity,
                    'total_cost' => (float) $totals->total_cost,
                ]
            ]);
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function export(PaginateRequest $request)
    {
        try {
            return Excel::download(new WastageReportExport($this->buildQuery($request)), 'wastage-report.xlsx');
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    private function buildQuery($request)
    {
        $query = InventoryWastage::with(['inventory', 'branch', 'createdBy'])
            ->select('inventory_wastages.*');

        if ($request->filled('branch_id')) {
            $query->where('inventory_wastages.branch_id', $request->branch_id);
        } else if (auth()->check() && (int) auth()->user()->branch_id > 0) {
            $query->where('inventory_wastages.branch_id', auth()->user()->branch_id);
        }

        if ($request->filled('inventory_id')) {
            $query->where('inventory_wastages.inventory_id', $request->inventory_id);
        }

        if ($request->filled('reason')) {
            $query->where('inventory_wastages.reason', $request->reason);
        }

        if ($request->filled('from_date') && $request->filled('to_date')) {
            $query->whereDate('inventory_wastages.created_at', '>=', $request->from_date)
                ->whereDate('inventory_wastages.created_at', '<=', $request->to_date);
        }

        return $query->orderBy('inventory_wastages.created_at', 'desc');
    }
}
