<?php

namespace App\Http\Controllers\Admin;

use Exception;
use App\Models\DiningTable;
use App\Models\TableSession;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Log;

class TableMapController extends AdminController
{
    public function __construct()
    {
        parent::__construct();
    }

    public static function middleware(): array
    {
        return [
            new Middleware('permission:table-map', only: ['index', 'update']),
        ];
    }

    public function index(Request $request)
    {
        try {
            // Get all dining tables (automatically scoped to branch by BranchScope)
            $tables = DiningTable::orderBy('name', 'asc')->get();

            // For each table, determine status, capacity (size), section, active_order_id
            $data = [];
            foreach ($tables as $table) {
                // Find any active session (not closed)
                $activeSession = TableSession::where('dining_table_id', $table->id)
                    ->where('status', '!=', 'closed')
                    ->first();

                $status = $table->table_status ?? 'available';
                $activeOrderId = null;
                $activeOrderSerialNo = null;

                if ($activeSession) {
                    $status = 'occupied';
                    // Find active order for this session
                    $activeOrder = Order::where('dining_table_id', $table->id)
                        ->where('order_type', \App\Enums\OrderType::DINING_TABLE)
                        ->whereHas('orderItems', function ($query) use ($activeSession) {
                            $query->where('table_session_id', $activeSession->id);
                        })
                        ->latest()
                        ->first();
                    if ($activeOrder) {
                        $activeOrderId = $activeOrder->id;
                        $activeOrderSerialNo = $activeOrder->order_serial_no;
                    }
                }

                $data[] = [
                    'id' => $table->id,
                    'name' => $table->name,
                    'status' => $status,
                    'capacity' => $table->size,
                    'section' => $table->section ?? 'Main Hall',
                    'active_order_id' => $activeOrderId,
                    'active_order_serial_no' => $activeOrderSerialNo,
                ];
            }

            return response()->json($data);
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function update(Request $request)
    {
        try {
            $request->validate([
                'table_id' => 'required|integer|exists:dining_tables,id',
                'status' => 'required|string|in:available,occupied,cleaning,reserved',
            ]);

            $table = DiningTable::find($request->table_id);
            if (!$table) {
                return response(['status' => false, 'message' => 'Table not found'], 404);
            }

            $status = $request->status;

            // Update local table_status column
            $table->table_status = $status;
            $table->save();

            // If updating status to 'cleaning' or 'available', close any active session
            if (in_array($status, ['cleaning', 'available'])) {
                $activeSession = TableSession::where('dining_table_id', $table->id)
                    ->where('status', '!=', 'closed')
                    ->first();
                if ($activeSession) {
                    $hasActiveOrder = Order::where('dining_table_id', $table->id)
                        ->where('order_type', \App\Enums\OrderType::DINING_TABLE)
                        ->whereHas('orderItems', function ($query) use ($activeSession) {
                            $query->where('table_session_id', $activeSession->id);
                        })
                        ->exists();

                    if ($activeSession->subtotal > 0 || $hasActiveOrder) {
                        try {
                            $markPaidRequest = new Request();
                            $markPaidRequest->merge([
                                'payment_method' => \App\Enums\PaymentGateway::CASH_ON_DELIVERY,
                                'pos_payment_method' => \App\Enums\PosPaymentMethod::CASH,
                                'pos_payment_note' => 'Paid via Clear Table'
                            ]);
                            app(\App\Services\TableSessionService::class)->markPaid($activeSession, $markPaidRequest);
                        } catch (\Exception $e) {
                            Log::error("Failed to mark table session paid on status update: " . $e->getMessage());
                        }
                    }

                    $activeSession->status = 'closed';
                    $activeSession->save();
                }
            }

            // Emit live event for WebSocket updates
            try {
                event(new \App\Events\TableOrderUpdated($table->branch_id, 'table_updated', [
                    'table_id' => $table->id,
                    'status' => $status
                ]));
            } catch (\Exception $e) {
                Log::error("Broadcasting table update failed: " . $e->getMessage());
            }

            return response()->json([
                'status' => true,
                'message' => 'Table status updated successfully',
                'data' => [
                    'id' => $table->id,
                    'status' => $status,
                ]
            ]);
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }
}
