<?php

namespace App\Services;

use Exception;
use App\Models\Order;
use App\Enums\OrderType;
use Illuminate\Support\Facades\Log;
use App\Http\Requests\PaginateRequest;
use App\Libraries\QueryExceptionLibrary;

class OnlineSaleReportService
{
    protected array $orderFilter = [
        'order_serial_no',
        'branch_id',
    ];

    /**
     * @throws Exception
     */
    public function list(PaginateRequest $request)
    {
        try {
            $requests = $request->all();
            $method = $request->get('paginate', 0) == 1 ? 'paginate' : 'get';
            $methodValue = $request->get('paginate', 0) == 1 ? $request->get('per_page', 10) : '*';
            $orderColumn = $request->get('order_column') ?? 'id';
            $orderType = $request->get('order_by') ?? 'desc';

            return Order::with('orderItems.item', 'branch')
                ->where(function ($q) {
                    $q->whereIn('delivery_provider', ['zomato', 'swiggy', 'Zomato', 'Swiggy', 'ZOMATO', 'SWIGGY']);
                })
                ->where(function ($query) use ($requests) {
                    if (isset($requests['from_date']) && isset($requests['to_date'])) {
                        $first_date = Date('Y-m-d', strtotime($requests['from_date']));
                        $last_date = Date('Y-m-d', strtotime($requests['to_date']));
                        $query->whereDate('order_datetime', '>=', $first_date)
                              ->whereDate('order_datetime', '<=', $last_date);
                    }
                    foreach ($requests as $key => $request_val) {
                        if (in_array($key, $this->orderFilter) && $request_val) {
                            if ($key === 'branch_id') {
                                $query->where($key, $request_val);
                            } else {
                                $query->where($key, 'like', '%' . $request_val . '%');
                            }
                        }
                    }

                    if (isset($requests['partner']) && $requests['partner']) {
                        $partner = strtolower($requests['partner']);
                        $query->where(function ($q) use ($partner) {
                            $q->where('delivery_provider', $partner);
                        });
                    }
                })->orderBy($orderColumn, $orderType)->$method(
                    $methodValue
                );
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function overview(PaginateRequest $request)
    {
        try {
            $requests = $request->all();
            $query = Order::where(function ($q) {
                    $q->whereIn('delivery_provider', ['zomato', 'swiggy', 'Zomato', 'Swiggy', 'ZOMATO', 'SWIGGY']);
                })
                ->where(function ($query) use ($requests) {
                    if (isset($requests['from_date']) && isset($requests['to_date'])) {
                        $first_date = Date('Y-m-d', strtotime($requests['from_date']));
                        $last_date = Date('Y-m-d', strtotime($requests['to_date']));
                        $query->whereDate('order_datetime', '>=', $first_date)
                              ->whereDate('order_datetime', '<=', $last_date);
                    }
                    foreach ($requests as $key => $request_val) {
                        if (in_array($key, $this->orderFilter) && $request_val) {
                            if ($key === 'branch_id') {
                                $query->where($key, $request_val);
                            } else {
                                $query->where($key, 'like', '%' . $request_val . '%');
                            }
                        }
                    }

                    if (isset($requests['partner']) && $requests['partner']) {
                        $partner = strtolower($requests['partner']);
                        $query->where(function ($q) use ($partner) {
                            $q->where('delivery_provider', $partner);
                        });
                    }
                });

            $orders = $query->get(['total', 'delivery_provider']);
            
            $zomatoTotal = 0;
            $swiggyTotal = 0;

            foreach ($orders as $order) {
                $partner = strtolower($order->delivery_provider);
                if ($partner === 'zomato') {
                    $zomatoTotal += $order->total;
                } elseif ($partner === 'swiggy') {
                    $swiggyTotal += $order->total;
                }
            }

            return [
                'zomato' => $zomatoTotal,
                'swiggy' => $swiggyTotal,
                'total' => $zomatoTotal + $swiggyTotal,
            ];
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function voidOrder(Order $order, $reason = null, $userId = null)
    {
        try {
            $order->void_reason = $reason;
            $order->void_by = $userId;
            $order->void_at = now();
            $order->save();
            $order->delete();
            return true;
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }
}
