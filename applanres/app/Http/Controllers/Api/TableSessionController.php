<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\TableSession;
use App\Models\OrderItem;
use App\Services\TableSessionService;
use Exception;
use Illuminate\Http\Request;

class TableSessionController extends Controller
{
    private TableSessionService $tableSessionService;

    public function __construct(TableSessionService $tableSessionService)
    {
        $this->tableSessionService = $tableSessionService;
    }

    public function showOrCreate(Request $request, $table_id)
    {
        try {
            $branch_id = $request->header('branch_id') ?? 1; // Or fallback based on table relation
            return response()->json([
                'data' => $this->tableSessionService->showOrCreate($table_id, $branch_id)
            ]);
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function addItem(Request $request, TableSession $session)
    {
        try {
            return response()->json([
                'data' => $this->tableSessionService->addItem($session, $request)
            ]);
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function addItemsBatch(Request $request, $table_id)
    {
        try {
            $branch_id = $request->branch_id ?? $request->header('branch_id') ?? 1;
            return response()->json([
                'data' => $this->tableSessionService->addItemsBatch($table_id, $branch_id, $request)
            ]);
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function syncItemsBatch(Request $request, $table_id)
    {
        try {
            $branch_id = $request->branch_id ?? $request->header('branch_id') ?? 1;
            return response()->json([
                'data' => $this->tableSessionService->syncItemsBatch($table_id, $branch_id, $request)
            ]);
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function markPaidByTable(Request $request, $table_id)
    {
        try {
            $branch_id = $request->branch_id ?? $request->header('branch_id') ?? 1;
            return response()->json([
                'data' => $this->tableSessionService->markPaidByTable($table_id, $branch_id, $request)
            ]);
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function updateItem(Request $request, OrderItem $orderItem)
    {
        try {
            return response()->json([
                'data' => $this->tableSessionService->updateItem($orderItem, $request)
            ]);
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function applyDiscount(Request $request, TableSession $session)
    {
        try {
            $request->validate(['discount' => 'required|numeric|min:0']);
            return response()->json([
                'data' => $this->tableSessionService->applyDiscount($session, $request)
            ]);
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function markPaid(Request $request, TableSession $session)
    {
        try {
            return response()->json([
                'data' => $this->tableSessionService->markPaid($session, $request)
            ]);
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }
}
