<?php

namespace App\Services;

use Exception;
use App\Models\Order;
use App\Models\Branch;
use App\Enums\OrderType;
use App\Enums\PosPaymentMethod;
use App\Libraries\AppLibrary;
use App\Http\Requests\PaginateRequest;
use App\Libraries\QueryExceptionLibrary;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ExecutiveSalesSummaryService
{
    /**
     * Get aggregated executive sales summary report based on filters.
     *
     * @param PaginateRequest $request
     * @return array
     * @throws Exception
     */
    public function getSummary(PaginateRequest $request): array
    {
        try {
            $user = auth()->user();
            $assignedBranchIds = $user ? $user->assignedBranchIds() : [1];

            // 1. Resolve branch filter
            $selectedBranchId = $request->get('branch_id');
            if ($selectedBranchId && $selectedBranchId !== 'all') {
                if (in_array((int)$selectedBranchId, $assignedBranchIds)) {
                    $branchFilter = [(int)$selectedBranchId];
                } else {
                    // Unauthorized branch access
                    $branchFilter = [];
                }
            } else {
                $branchFilter = $assignedBranchIds;
            }

            // 2. Base Query Builder
            $query = Order::withoutGlobalScope(\App\Models\Scopes\BranchScope::class)
                ->whereIn('branch_id', $branchFilter)
                ->whereNull('deleted_at'); // Filter out voided/soft-deleted orders

            // Date Range Filter
            if ($request->filled('from_date') && $request->filled('to_date')) {
                $startDate = date('Y-m-d 00:00:00', strtotime($request->get('from_date')));
                $endDate = date('Y-m-d 23:59:59', strtotime($request->get('to_date')));
                $query->whereBetween('order_datetime', [$startDate, $endDate]);
            }

            // Cashier Filter (creator_id)
            if ($request->filled('cashier_id') && $request->get('cashier_id') !== 'all') {
                $query->where('creator_id', (int)$request->get('cashier_id'));
            }

            // Order Type Filter
            if ($request->filled('order_type') && $request->get('order_type') !== 'all') {
                $orderTypeInput = $request->get('order_type');
                if ($orderTypeInput === 'zomato') {
                    $query->where('order_type', OrderType::DELIVERY)
                          ->whereIn('delivery_provider', ['zomato', 'Zomato', 'ZOMATO']);
                } elseif ($orderTypeInput === 'swiggy') {
                    $query->where('order_type', OrderType::DELIVERY)
                          ->whereIn('delivery_provider', ['swiggy', 'Swiggy', 'SWIGGY']);
                } elseif ($orderTypeInput === 'magicpin') {
                    $query->where('order_type', OrderType::DELIVERY)
                          ->whereIn('delivery_provider', ['magicpin', 'Magicpin', 'MAGICPIN']);
                } elseif ($orderTypeInput === 'delivery_standard') {
                    $query->where('order_type', OrderType::DELIVERY)
                          ->where(function ($q) {
                              $q->whereNull('delivery_provider')
                                ->orWhereNotIn('delivery_provider', ['zomato', 'swiggy', 'magicpin', 'Zomato', 'Swiggy', 'Magicpin', 'ZOMATO', 'SWIGGY', 'MAGICPIN']);
                          });
                } else {
                    $query->where('order_type', (int)$orderTypeInput);
                }
            }

            // Delivery Provider Filter
            if ($request->filled('delivery_provider') && $request->get('delivery_provider') !== 'all') {
                $query->where('delivery_provider', strtolower($request->get('delivery_provider')));
            }

            // Payment Mode Filter
            if ($request->filled('payment_method') && $request->get('payment_method') !== 'all') {
                $pm = (int)$request->get('payment_method');
                $query->where(function ($q) use ($pm) {
                    $q->where('pos_payment_method', $pm)
                      ->orWhereExists(function ($sub) use ($pm) {
                          $sub->select(DB::raw(1))
                              ->from('payments')
                              ->whereRaw('payments.order_id = orders.id')
                              ->where('payments.status', 'completed')
                              ->where('payments.payment_method', $pm);
                      });
                });
            }

            // 3. Compute Main Aggregates (KPIs & Billing Summary)
            $mainAggregatesQuery = clone $query;
            $totals = $mainAggregatesQuery->selectRaw("
                COUNT(id) as order_count,
                MIN(order_serial_no) as min_invoice,
                MAX(order_serial_no) as max_invoice,
                SUM(subtotal) as subtotal_sum,
                SUM(discount) as discount_sum,
                SUM(delivery_charge) as delivery_charge_sum,
                SUM(extra_charge) as extra_charge_sum,
                SUM(cgst) as cgst_sum,
                SUM(sgst) as sgst_sum,
                SUM(total_tax) as tax_sum,
                SUM(round_off) as round_off_sum,
                SUM(total) as grand_total_sum
            ")->reorder()->first();

            $totalOrders = (int)($totals->order_count ?? 0);
            $totalSales = (float)($totals->grand_total_sum ?? 0);
            $averageBillValue = $totalOrders > 0 ? ($totalSales / $totalOrders) : 0.0;
            $totalGst = (float)($totals->tax_sum ?? 0);
            $totalDiscounts = (float)($totals->discount_sum ?? 0);

            $billingSummary = [
                'order_count' => $totalOrders,
                'invoice_range' => ($totals->min_invoice && $totals->max_invoice) 
                                    ? $totals->min_invoice . ' - ' . $totals->max_invoice 
                                    : 'N/A',
                'subtotal' => (float)($totals->subtotal_sum ?? 0),
                'discount' => $totalDiscounts,
                'delivery_charge' => (float)($totals->delivery_charge_sum ?? 0),
                'extra_charge' => (float)($totals->extra_charge_sum ?? 0),
                'cgst' => (float)($totals->cgst_sum ?? 0),
                'sgst' => (float)($totals->sgst_sum ?? 0),
                'round_off' => (float)($totals->round_off_sum ?? 0),
                'grand_total' => $totalSales,
            ];

            // 4. Compute Order Type Breakdown
            $orderTypesBreakdownQuery = clone $query;
            $orderTypesRaw = $orderTypesBreakdownQuery
                ->selectRaw("
                    order_type,
                    delivery_provider,
                    COUNT(id) as count,
                    SUM(total) as amount
                ")
                ->groupBy('order_type', 'delivery_provider')
                ->reorder()
                ->get();

            $orderTypeSummary = [
                'dine_in' => ['count' => 0, 'amount' => 0.0],
                'takeaway' => ['count' => 0, 'amount' => 0.0],
                'delivery_standard' => ['count' => 0, 'amount' => 0.0],
                'zomato' => ['count' => 0, 'amount' => 0.0],
                'swiggy' => ['count' => 0, 'amount' => 0.0],
                'magicpin' => ['count' => 0, 'amount' => 0.0],
            ];

            foreach ($orderTypesRaw as $row) {
                $type = (int)$row->order_type;
                $provider = strtolower($row->delivery_provider ?? '');

                if ($type === OrderType::DINING_TABLE) {
                    $orderTypeSummary['dine_in']['count'] += (int)$row->count;
                    $orderTypeSummary['dine_in']['amount'] += (float)$row->amount;
                } elseif ($type === OrderType::TAKEAWAY) {
                    $orderTypeSummary['takeaway']['count'] += (int)$row->count;
                    $orderTypeSummary['takeaway']['amount'] += (float)$row->amount;
                } elseif ($type === OrderType::DELIVERY) {
                    if ($provider === 'zomato') {
                        $orderTypeSummary['zomato']['count'] += (int)$row->count;
                        $orderTypeSummary['zomato']['amount'] += (float)$row->amount;
                    } elseif ($provider === 'swiggy') {
                        $orderTypeSummary['swiggy']['count'] += (int)$row->count;
                        $orderTypeSummary['swiggy']['amount'] += (float)$row->amount;
                    } elseif ($provider === 'magicpin') {
                        $orderTypeSummary['magicpin']['count'] += (int)$row->count;
                        $orderTypeSummary['magicpin']['amount'] += (float)$row->amount;
                    } else {
                        $orderTypeSummary['delivery_standard']['count'] += (int)$row->count;
                        $orderTypeSummary['delivery_standard']['amount'] += (float)$row->amount;
                    }
                } elseif ($type === OrderType::POS) {
                    // Treat POS orders as Takeaway / Direct counter orders
                    $orderTypeSummary['takeaway']['count'] += (int)$row->count;
                    $orderTypeSummary['takeaway']['amount'] += (float)$row->amount;
                }
            }

            // 5. Compute Payments Summary
            $paymentsQuery = clone $query;
            $matchingOrderIds = $paymentsQuery->pluck('id')->toArray();

            $paymentsRaw = DB::table('payments')
                ->whereIn('order_id', $matchingOrderIds)
                ->where('status', 'completed')
                ->select('order_id', 'payment_method', 'amount')
                ->get();

            $paymentsByOrder = $paymentsRaw->groupBy('order_id');

            $paymentSummary = [
                'cash' => ['count' => 0, 'amount' => 0.0],
                'card' => ['count' => 0, 'amount' => 0.0],
                'upi' => ['count' => 0, 'amount' => 0.0],
                'wallet' => ['count' => 0, 'amount' => 0.0],
                'split' => ['count' => 0, 'amount' => 0.0],
            ];

            $processedOrderIds = [];

            foreach ($paymentsByOrder as $orderId => $orderPayments) {
                $processedOrderIds[] = $orderId;
                foreach ($orderPayments as $payment) {
                    $method = (int)$payment->payment_method;
                    $amount = (float)$payment->amount;

                    $key = 'wallet';
                    if ($method === PosPaymentMethod::CASH) {
                        $key = 'cash';
                    } elseif ($method === PosPaymentMethod::CARD) {
                        $key = 'card';
                    } elseif ($method === PosPaymentMethod::MOBILE_BANKING) {
                        $key = 'upi';
                    } elseif ($method === PosPaymentMethod::OTHER) {
                        $key = 'wallet';
                    }

                    $paymentSummary[$key]['count']++;
                    $paymentSummary[$key]['amount'] += $amount;
                }
            }

            // Fallback for legacy orders that don't have records in the 'payments' table
            $legacyOrders = clone $query;
            $legacyOrdersData = $legacyOrders->whereNotIn('id', $processedOrderIds)
                ->select('pos_payment_method', 'total')
                ->get();

            foreach ($legacyOrdersData as $order) {
                $method = (int)($order->pos_payment_method ?? PosPaymentMethod::CASH);
                $amount = (float)$order->total;

                $key = 'wallet';
                if ($method === PosPaymentMethod::CASH) {
                    $key = 'cash';
                } elseif ($method === PosPaymentMethod::CARD) {
                    $key = 'card';
                } elseif ($method === PosPaymentMethod::MOBILE_BANKING) {
                    $key = 'upi';
                } elseif ($method === PosPaymentMethod::OTHER) {
                    $key = 'wallet';
                }

                $paymentSummary[$key]['count']++;
                $paymentSummary[$key]['amount'] += $amount;
            }

            // 6. Compute GST Slab Summary
            $gstSummaryRaw = DB::table('order_items')
                ->join('orders', 'order_items.order_id', '=', 'orders.id')
                ->whereIn('orders.id', $matchingOrderIds)
                ->whereNotNull('order_items.tax_rate')
                ->where('order_items.tax_rate', '>', 0)
                ->selectRaw('order_items.tax_rate, SUM(order_items.tax_amount) as total_tax')
                ->groupBy('order_items.tax_rate')
                ->get();

            $gstSummary = [];
            foreach ($gstSummaryRaw as $row) {
                $rate = (float)$row->tax_rate;
                $tax = (float)$row->total_tax;
                $gstSummary[] = [
                    'slab' => $rate . '% GST',
                    'cgst_rate' => ($rate / 2) . '%',
                    'sgst_rate' => ($rate / 2) . '%',
                    'cgst_amount' => $tax / 2,
                    'sgst_amount' => $tax / 2,
                    'total_amount' => $tax
                ];
            }

            // 7. Compute Online Delivery Summary (Zomato/Swiggy specifics)
            $zomatoSales = (float)($orderTypeSummary['zomato']['amount']);
            $zomatoCount = (int)($orderTypeSummary['zomato']['count']);
            $zomatoTax = (float)Order::withoutGlobalScope(\App\Models\Scopes\BranchScope::class)
                ->whereIn('id', $matchingOrderIds)
                ->whereIn('delivery_provider', ['zomato', 'Zomato', 'ZOMATO'])
                ->sum('total_tax');

            $swiggySales = (float)($orderTypeSummary['swiggy']['amount']);
            $swiggyCount = (int)($orderTypeSummary['swiggy']['count']);
            $swiggyTax = (float)Order::withoutGlobalScope(\App\Models\Scopes\BranchScope::class)
                ->whereIn('id', $matchingOrderIds)
                ->whereIn('delivery_provider', ['swiggy', 'Swiggy', 'SWIGGY'])
                ->sum('total_tax');

            $onlineDeliverySummary = [
                'zomato_count' => $zomatoCount,
                'zomato_sales' => $zomatoSales,
                'zomato_gst' => $zomatoTax,
                'swiggy_count' => $swiggyCount,
                'swiggy_sales' => $swiggySales,
                'swiggy_gst' => $swiggyTax,
                'total_sales' => $zomatoSales + $swiggySales,
                'total_gst' => $zomatoTax + $swiggyTax,
                'commission' => ($zomatoSales + $swiggySales) * 0.20, // simulated 20% commission estimation
            ];

            // 8. Compute Top Selling Items
            $topSellingItems = DB::table('order_items')
                ->join('orders', 'order_items.order_id', '=', 'orders.id')
                ->join('items', 'order_items.item_id', '=', 'items.id')
                ->whereIn('orders.id', $matchingOrderIds)
                ->selectRaw('items.name as item_name, SUM(order_items.quantity) as qty_sold, SUM(order_items.total_price) as revenue')
                ->groupBy('order_items.item_id', 'items.name')
                ->orderByDesc('qty_sold')
                ->limit(10)
                ->get()
                ->map(function ($item) {
                    return [
                        'item_name' => $item->item_name,
                        'qty_sold' => (int)$item->qty_sold,
                        'revenue' => (float)$item->revenue
                    ];
                })
                ->toArray();

            return [
                'kpis' => [
                    'total_orders' => $totalOrders,
                    'total_sales' => $totalSales,
                    'average_bill_value' => $averageBillValue,
                    'total_gst' => $totalGst,
                    'total_discounts' => $totalDiscounts,
                ],
                'billing_summary' => $billingSummary,
                'order_type_summary' => $orderTypeSummary,
                'payment_summary' => $paymentSummary,
                'gst_summary' => $gstSummary,
                'online_delivery_summary' => $onlineDeliverySummary,
                'top_selling_items' => $topSellingItems,
            ];
        } catch (Exception $exception) {
            Log::info("ExecutiveSalesSummaryService failed: " . $exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }
}
