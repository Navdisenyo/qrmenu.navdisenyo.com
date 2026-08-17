<?php

namespace App\Http\Controllers\Admin;

use Exception;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Item;
use App\Models\ItemVariation;
use App\Models\Inventory;
use App\Models\Expense;
use App\Models\Branch;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Traits\DefaultAccessModelTrait;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class InventoryReportController extends AdminController
{
    use DefaultAccessModelTrait;

    /**
     * Get Profit & Loss Report.
     */
    public function profitLoss(Request $request)
    {
        try {
            $requests = $request->all();
            $branchId = $this->resolveBranchId($requests);

            $fromDate = $request->query('from_date', date('Y-m-01'));
            $toDate = $request->query('to_date', date('Y-m-d'));

            // Fetch paid/completed orders in the branch and date range
            $orders = Order::where('branch_id', $branchId)
                ->whereDate('order_datetime', '>=', $fromDate)
                ->whereDate('order_datetime', '<=', $toDate)
                ->where(function ($query) {
                    $query->where('payment_status', PaymentStatus::PAID)
                          ->orWhere('status', OrderStatus::DELIVERED);
                })
                ->with('orderItems')
                ->get();

            $totalSales = 0.0;
            $totalFoodCost = 0.0;

            foreach ($orders as $order) {
                // We use subtotal (before tax/discounts) or subtotal - discount as the menu sales revenue
                $orderSales = (float)$order->subtotal - (float)$order->discount;
                $totalSales += max(0.0, $orderSales);

                foreach ($order->orderItems as $item) {
                    $variationId = null;
                    $decoded = json_decode($item->item_variations);
                    if (!empty($decoded)) {
                        foreach ((array)$decoded as $v) {
                            if (isset($v->id)) {
                                $variationId = $v->id;
                                break;
                            }
                        }
                    }

                    $itemCostPrice = 0.0;
                    if ($variationId) {
                        $itemCostPrice = (float)DB::table('item_variations')->where('id', $variationId)->value('cost_price');
                    } else {
                        $itemCostPrice = (float)DB::table('items')->where('id', $item->item_id)->value('cost_price');
                    }

                    $totalFoodCost += $itemCostPrice * (float)$item->quantity;
                }
            }

            // Sum expenses in the date range and branch
            $totalExpenses = (float)Expense::where('branch_id', $branchId)
                ->whereBetween('date', [$fromDate, $toDate])
                ->sum('amount');

            $netProfit = $totalSales - $totalFoodCost - $totalExpenses;

            return response()->json([
                'status' => true,
                'data'   => [
                    'sales'       => round($totalSales, 2),
                    'food_cost'   => round($totalFoodCost, 2),
                    'expenses'    => round($totalExpenses, 2),
                    'net_profit'  => round($netProfit, 2),
                    'branch_id'   => $branchId,
                    'branch_name' => Branch::find($branchId)?->name ?? 'Default Branch',
                    'from_date'   => $fromDate,
                    'to_date'     => $toDate
                ]
            ]);
        } catch (Exception $exception) {
            return response()->json([
                'status'  => false,
                'message' => $exception->getMessage()
            ], 422);
        }
    }

    /**
     * Get Food Costing Report for Menu Items.
     */
    public function foodCost(Request $request)
    {
        try {
            // Get all items and variations to calculate costing margins
            $items = Item::with('variations')->get();
            $data = [];

            foreach ($items as $item) {
                if ($item->variations->isNotEmpty()) {
                    foreach ($item->variations as $var) {
                        $salePrice = (float)$var->price;
                        $costPrice = (float)$var->cost_price;
                        $margin = $salePrice - $costPrice;
                        $percentage = $salePrice > 0 ? ($costPrice / $salePrice) * 100 : 0;

                        $data[] = [
                            'item_id'        => $item->id,
                            'name'           => $item->name . ' (' . $var->name . ')',
                            'sale_price'     => round($salePrice, 2),
                            'cost_price'     => round($costPrice, 2),
                            'margin'         => round($margin, 2),
                            'cost_percent'   => round($percentage, 2),
                            'has_recipe'     => DB::table('item_recipes')->where('item_id', $item->id)->where('item_variation_id', $var->id)->exists()
                        ];
                    }
                } else {
                    $salePrice = (float)$item->price;
                    $costPrice = (float)$item->cost_price;
                    $margin = $salePrice - $costPrice;
                    $percentage = $salePrice > 0 ? ($costPrice / $salePrice) * 100 : 0;

                    $data[] = [
                        'item_id'        => $item->id,
                        'name'           => $item->name,
                        'sale_price'     => round($salePrice, 2),
                        'cost_price'     => round($costPrice, 2),
                        'margin'         => round($margin, 2),
                        'cost_percent'   => round($percentage, 2),
                        'has_recipe'     => DB::table('item_recipes')->where('item_id', $item->id)->whereNull('item_variation_id')->exists()
                    ];
                }
            }

            return response()->json([
                'status' => true,
                'data'   => $data
            ]);
        } catch (Exception $exception) {
            return response()->json([
                'status'  => false,
                'message' => $exception->getMessage()
            ], 422);
        }
    }

    /**
     * Get Low Stock Alert List.
     */
    public function lowStock(Request $request)
    {
        try {
            $requests = $request->all();
            $branchId = $this->resolveBranchId($requests);

            $lowStockItems = Inventory::where('branch_id', $branchId)
                ->where(function($query) {
                    $query->whereRaw('stock_quantity <= alert_quantity');
                })
                ->get();

            $formatted = $lowStockItems->map(function ($item) {
                return [
                    'id'             => $item->id,
                    'name'           => $item->name,
                    'sku'            => $item->sku,
                    'unit'           => $item->unit,
                    'stock_quantity' => (float)$item->stock_quantity,
                    'alert_quantity' => (float)$item->alert_quantity,
                    'supplier'       => $item->supplier ?? '',
                ];
            });

            return response()->json([
                'status' => true,
                'data'   => $formatted
            ]);
        } catch (Exception $exception) {
            return response()->json([
                'status'  => false,
                'message' => $exception->getMessage()
            ], 422);
        }
    }

    /**
     * Get Inventory Stock Valuation Report.
     */
    public function inventoryValuation(Request $request)
    {
        try {
            $requests = $request->all();
            $branchId = $this->resolveBranchId($requests);

            $inventories = Inventory::where('branch_id', $branchId)->get();

            $totalItems = $inventories->count();
            $totalStockValue = 0.0;

            $formatted = $inventories->map(function ($item) use (&$totalStockValue) {
                $stockValue = (float)$item->stock_quantity * (float)$item->purchase_price;
                $totalStockValue += $stockValue;

                return [
                    'id'             => $item->id,
                    'name'           => $item->name,
                    'sku'            => $item->sku,
                    'unit'           => $item->unit,
                    'stock_quantity' => (float)$item->stock_quantity,
                    'alert_quantity' => (float)$item->alert_quantity,
                    'purchase_price' => (float)$item->purchase_price,
                    'stock_value'    => round($stockValue, 2),
                    'is_low_stock'   => $item->stock_quantity <= $item->alert_quantity,
                    'status'         => $item->status,
                ];
            });

            return response()->json([
                'status' => true,
                'data'   => [
                    'items'             => $formatted,
                    'total_items'       => $totalItems,
                    'total_stock_value' => round($totalStockValue, 2)
                ]
            ]);
        } catch (Exception $exception) {
            return response()->json([
                'status'  => false,
                'message' => $exception->getMessage()
            ], 422);
        }
    }

    /**
     * Get Inventory Purchase Report.
     */
    public function purchaseReport(Request $request)
    {
        try {
            $requests = $request->all();
            $branchId = $this->resolveBranchId($requests);

            $inventories = Inventory::where('branch_id', $branchId)->get();

            $totalItems = $inventories->count();
            $totalPurchaseValue = 0.0;

            $formatted = $inventories->map(function ($item) use (&$totalPurchaseValue) {
                $purchaseValue = (float)$item->purchase_quantity * (float)$item->purchase_price;
                $totalPurchaseValue += $purchaseValue;

                return [
                    'id'                => $item->id,
                    'name'              => $item->name,
                    'sku'               => $item->sku,
                    'unit'              => $item->unit,
                    'purchase_quantity' => (float)$item->purchase_quantity,
                    'purchase_price'    => (float)$item->purchase_price,
                    'purchase_value'    => round($purchaseValue, 2),
                    'supplier'          => $item->supplier ?? '',
                    'status'            => $item->status,
                ];
            });

            return response()->json([
                'status' => true,
                'data'   => [
                    'items'                => $formatted,
                    'total_items'          => $totalItems,
                    'total_purchase_value' => round($totalPurchaseValue, 2)
                ]
            ]);
        } catch (Exception $exception) {
            return response()->json([
                'status'  => false,
                'message' => $exception->getMessage()
            ], 422);
        }
    }

    /**
     * Helper to resolve branch.
     */
    private function resolveBranchId(array $requests = []): int
    {
        if (Auth::check() && (int) Auth::user()->branch_id > 0) {
            return (int) Auth::user()->branch_id;
        }

        if (isset($requests['branch_id']) && (int) $requests['branch_id'] > 0) {
            return (int) $requests['branch_id'];
        }

        return $this->currentBranchId();
    }
}
