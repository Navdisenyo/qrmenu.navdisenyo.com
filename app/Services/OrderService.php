<?php

namespace App\Services;

use Exception;
use Carbon\Carbon;
use App\Models\Tax;
use App\Models\Item;
use App\Models\User;
use App\Models\Order;
use App\Enums\TaxType;
use App\Models\Address;
use App\Enums\OrderType;
use App\Models\OrderItem;
use App\Services\PricingService;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\OrderAddress;
use Illuminate\Http\Request;
use App\Libraries\AppLibrary;
use App\Models\FrontendOrder;
use App\Models\PaymentGateway;
use App\Events\SendOrderGotSms;
use App\Events\SendOrderGotMail;
use App\Events\SendOrderGotPush;
use Illuminate\Support\Facades\DB;
use App\Http\Requests\OrderRequest;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use App\Http\Requests\PaginateRequest;
use App\Http\Requests\PosOrderRequest;
use App\Http\Requests\TableOrderRequest;
use App\Libraries\QueryExceptionLibrary;
use Dipokhalder\Settings\Facades\Settings;
use App\Http\Requests\OrderStatusRequest;
use App\Http\Requests\PaymentStatusRequest;
use App\Http\Requests\TableOrderDiscountRequest;
use App\Http\Requests\TableOrderTokenRequest;

class OrderService
{
    public object $order;
    protected array $orderFilter = [
        'order_serial_no',
        'user_id',
        'branch_id',
        'total',
        'order_type',
        'order_datetime',
        'payment_method',
        'payment_status',
        'status',
        'delivery_boy_id',
        'source'
    ];

    protected array $exceptFilter = [
        'excepts'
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

            return Order::with('transaction', 'orderItems', 'branch', 'user')->where(function ($query) use ($requests) {
                if (isset($requests['from_date']) && isset($requests['to_date'])) {
                    $first_date = Date('Y-m-d', strtotime($requests['from_date']));
                    $last_date = Date('Y-m-d', strtotime($requests['to_date']));
                    $query->whereDate('order_datetime', '>=', $first_date)->whereDate(
                        'order_datetime',
                        '<=',
                        $last_date
                    );
                }
                foreach ($requests as $key => $request) {
                    if (in_array($key, $this->orderFilter)) {
                        if ($key === "status") {
                            $query->where($key, (int) $request);
                        } else if ($key === 'payment_method') {
                            if ((int) $request > 0) {
                                if ((int) $request === 1) {
                                    $query->where('payment_method', 1)->where('pos_payment_method', null)->whereDoesntHave('transaction');
                                } else {
                                    $paymentGateway = PaymentGateway::findOrFail((int) $request);
                                    $query->whereHas('transaction', function ($q) use ($paymentGateway) {
                                        $q->where('payment_method', $paymentGateway->slug);
                                    });
                                }
                            } else {
                                $query->where('pos_payment_method', abs((int) $request));
                            }
                        } else {
                            $query->where($key, 'like', '%' . $request . '%');
                        }
                    }

                    if (in_array($key, $this->exceptFilter)) {
                        $explodes = explode('|', $request);
                        if (is_array($explodes)) {
                            foreach ($explodes as $explode) {
                                $query->where('order_type', '!=', $explode);
                            }
                        }
                    }
                }

                // Add condition for "exceptSource"
                if (isset($requests['exceptSource'])) {
                    $query->where('source', '!=', $requests['exceptSource']);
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
    public function userOrder(PaginateRequest $request, User $user)
    {
        try {
            $requests = $request->all();
            $method = $request->get('paginate', 0) == 1 ? 'paginate' : 'get';
            $methodValue = $request->get('paginate', 0) == 1 ? $request->get('per_page', 10) : '*';
            $orderColumn = $request->get('order_column') ?? 'id';
            $orderType = $request->get('order_by') ?? 'desc';

            return Order::with('transaction', 'orderItems', 'branch', 'user')->where('order_type', "!=", OrderType::POS)->where(function ($query) use ($requests, $user) {
                $query->where('user_id', $user->id);
                foreach ($requests as $key => $request) {
                    if (in_array($key, $this->orderFilter)) {
                        $query->where($key, 'like', '%' . $request . '%');
                    }
                    if (in_array($key, $this->exceptFilter)) {
                        $explodes = explode('|', $request);
                        if (is_array($explodes)) {
                            foreach ($explodes as $explode) {
                                $query->where('status', '!=', $explode);
                            }
                        }
                    }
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
    public function deliveredOrder(PaginateRequest $request, User $user)
    {
        try {
            $requests = $request->all();
            $method = $request->get('paginate', 0) == 1 ? 'paginate' : 'get';
            $methodValue = $request->get('paginate', 0) == 1 ? $request->get('per_page', 10) : '*';
            $orderColumn = $request->get('order_column') ?? 'id';
            $orderType = $request->get('order_by') ?? 'desc';

            return Order::where('delivery_boy_id', $user->id)->where('order_type', "!=", OrderType::POS)->where(
                        function ($query) use ($requests) {
                            foreach ($requests as $key => $request) {
                                if (in_array($key, $this->orderFilter)) {
                                    $query->where($key, 'like', '%' . $request . '%');
                                }
                                if (in_array($key, $this->exceptFilter)) {
                                    $explodes = explode('|', $request);
                                    if (is_array($explodes)) {
                                        foreach ($explodes as $explode) {
                                            $query->where('status', '!=', $explode);
                                        }
                                    }
                                }
                            }
                        }
                    )->orderBy($orderColumn, $orderType)->$method(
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
    public function myOrderStore(OrderRequest $request): object
    {
        try {
            DB::transaction(function () use ($request) {
                $this->order = Order::create(
                    $request->validated() + [
                        'user_id' => Auth::user()->id,
                        'status' => OrderStatus::PENDING,
                        'order_datetime' => date('Y-m-d H:i:s'),
                        'preparation_time' => Settings::group('site')->get('site_food_preparation_time')
                    ]
                );

                $i = 0;
                $totalTax = 0;
                $itemsArray = [];
                $requestItems = json_decode($request->items);
                $items = Item::get()->pluck('tax_id', 'id');
                $taxes = AppLibrary::pluck(Tax::get(), 'obj', 'id');

                $orderDiscount = $request->discount ?? 0;
                $orderSubtotal = $request->subtotal ?? 0;

                if (!blank($requestItems)) {
                    $orderTimestamp = now();
                    foreach ($requestItems as $item) {
                        $taxId = isset($items[$item->item_id]) ? $items[$item->item_id] : 0;
                        $taxName = isset($taxes[$taxId]) ? $taxes[$taxId]->name : null;
                        $taxRate = isset($taxes[$taxId]) ? $taxes[$taxId]->tax_rate : 0;
                        $taxType = isset($taxes[$taxId]) ? $taxes[$taxId]->type : TaxType::FIXED;
                        
                        $itemDiscount = 0;
                        if ($orderSubtotal > 0 && $orderDiscount > 0) {
                            $itemProportion = $item->total_price / $orderSubtotal;
                            $itemDiscount = $orderDiscount * $itemProportion;
                        }
                        $itemBaseAfterDiscount = $item->total_price - $itemDiscount;
                        
                        $taxPrice = $taxType === TaxType::FIXED ? $taxRate : ($itemBaseAfterDiscount * $taxRate) / 100;
                        $itemsArray[$i] = [
                            'order_id' => $this->order->id,
                            'branch_id' => $item->branch_id,
                            'item_id' => $item->item_id,
                            'quantity' => $item->quantity,
                            'discount' => (float) $item->discount + $itemDiscount,
                            'tax_name' => $taxName,
                            'tax_rate' => $taxRate,
                            'tax_type' => $taxType,
                            'tax_amount' => $taxPrice,
                            'price' => $item->item_price,
                            'item_variations' => json_encode($item->item_variations),
                            'item_extras' => json_encode($item->item_extras),
                            'instruction' => $item->instruction,
                            'item_variation_total' => $item->item_variation_total,
                            'item_extra_total' => $item->item_extra_total,
                            'total_price' => $item->total_price,
                            'created_at' => $orderTimestamp,
                            'updated_at' => $orderTimestamp,
                        ];
                        $totalTax = $totalTax + $taxPrice;
                        $i++;
                    }
                }

                if (!blank($itemsArray)) {
                    OrderItem::insert($itemsArray);
                }

                $this->order->order_serial_no = date('dmy') . $this->order->id;
                $this->order->total_tax = $totalTax;
                $this->order->sgst = $totalTax / 2;
                $this->order->cgst = $totalTax / 2;
                $this->order->discount_type = $request->discount_type ?? null;
                $this->order->discount_value = $request->discount_value ?? null;
                $this->order->subtotal = $request->subtotal ?? 0;
                $this->order->total = ($request->subtotal ?? 0) - ($request->discount ?? 0) + $totalTax + ($request->delivery_charge ?? 0);
                $this->order->save();

                if ($request->address_id) {
                    $address = Address::find($request->address_id);
                    if ($address) {
                        OrderAddress::create([
                            'order_id' => $this->order->id,
                            'user_id' => Auth::user()->id,
                            'label' => $address->label,
                            'address' => $address->address,
                            'apartment' => $address->apartment,
                            'latitude' => $address->latitude,
                            'longitude' => $address->longitude
                        ]);
                    }
                }
            });
            return $this->order;
        } catch (Exception $exception) {
            DB::rollBack();
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function posOrderStore(PosOrderRequest $request): object
    {
        try {
            if (!Schema::hasColumn('orders', 'extra_charge')) {
                Schema::table('orders', function (Blueprint $table) {
                    $table->decimal('extra_charge', 19, 6)->nullable()->default(0)->after('delivery_charge');
                });
            }
            DB::transaction(function () use ($request) {
                $token = $request->token;
                if (empty($token)) {
                    $orderTypeStr = $request->order_type == OrderType::DINING_TABLE ? 'D' : 'T';
                    $cacheKey = "pos_token:{$request->branch_id}:{$orderTypeStr}:" . date('Ymd');

                    \Illuminate\Support\Facades\Cache::add($cacheKey, 0, now()->addDays(1));
                    $seq = \Illuminate\Support\Facades\Cache::increment($cacheKey);

                    $token = "B{$request->branch_id}{$orderTypeStr}" . str_pad($seq, 3, '0', STR_PAD_LEFT);
                }

                if ($request->has('uuid') && !empty($request->uuid)) {
                    $existingOrder = Order::where('uuid', $request->uuid)->first();
                    if ($existingOrder) {
                        $this->order = $existingOrder;
                        return $existingOrder;
                    }
                }

                $this->order = Order::create(
                    $request->validated() + [
                        'uuid' => $request->uuid ?? null,
                        'device_id' => $request->device_id ?? null,
                        'offline_created_at' => $request->offline_created_at ?? null,
                        'user_id' => $request->customer_id ?? 2,
                        'status' => OrderStatus::ACCEPT,
                        'token' => $token,
                        'payment_status' => PaymentStatus::PAID,
                        'order_datetime' => date('Y-m-d H:i:s'),
                        'preparation_time' => Settings::group('order_setup')->get('order_setup_food_preparation_time'),
                        'delivery_provider' => $request->delivery_provider ?? 'customer'
                    ]
                );

                $i = 0;
                $totalTax = 0;
                $itemsArray = [];
                $requestItems = json_decode($request->items);
                $items = Item::get()->pluck('tax_id', 'id');
                $taxes = AppLibrary::pluck(Tax::get(), 'obj', 'id');

                $orderDiscount = $request->discount ?? 0;
                $orderSubtotal = $request->subtotal ?? 0;
                
                $actualOrderSubtotal = 0;
                if (!blank($requestItems)) {
                    $orderTimestamp = now();
                    foreach ($requestItems as $item) {
                        $taxId = isset($items[$item->item_id]) ? $items[$item->item_id] : 0;
                        $taxName = isset($taxes[$taxId]) ? $taxes[$taxId]->name : null;
                        $taxRate = isset($taxes[$taxId]) ? $taxes[$taxId]->tax_rate : 0;
                        $taxType = isset($taxes[$taxId]) ? $taxes[$taxId]->type : TaxType::FIXED;
                        
                        $dbItem = Item::find($item->item_id);
                        $pricingResult = PricingService::resolvePrice($dbItem, $request->order_type, $request->delivery_provider);
                        
                        $actualPrice = $pricingResult['billed_price'];
                        $actualTotalPrice = ($actualPrice + $item->item_variation_total + $item->item_extra_total) * $item->quantity;
                        $actualOrderSubtotal += $actualTotalPrice;
                        
                        $itemDiscount = 0;
                        if ($orderSubtotal > 0 && $orderDiscount > 0) {
                            $itemProportion = $actualTotalPrice / $orderSubtotal;
                            $itemDiscount = $orderDiscount * $itemProportion;
                        }
                        $itemBaseAfterDiscount = $actualTotalPrice - $itemDiscount;
                        
                        $taxPrice = $taxType === TaxType::FIXED ? $taxRate : ($itemBaseAfterDiscount * $taxRate) / 100;

                        $itemsArray[$i] = [
                            'order_id' => $this->order->id,
                            'branch_id' => $item->branch_id,
                            'item_id' => $item->item_id,
                            'quantity' => $item->quantity,
                            'discount' => (float) $item->discount + $itemDiscount,
                            'tax_name' => $taxName,
                            'tax_rate' => $taxRate,
                            'tax_type' => $taxType,
                            'tax_amount' => $taxPrice,
                            'price' => $actualPrice,
                            'original_price' => $pricingResult['original_price'],
                            'billed_price' => $pricingResult['billed_price'],
                            'online_price_used' => $pricingResult['online_price_used'],
                            'item_variations' => json_encode($item->item_variations),
                            'item_extras' => json_encode($item->item_extras),
                            'instruction' => $item->instruction,
                            'item_variation_total' => $item->item_variation_total,
                            'item_extra_total' => $item->item_extra_total,
                            'total_price' => $actualTotalPrice,
                            'created_at' => $orderTimestamp,
                            'updated_at' => $orderTimestamp,
                        ];
                        
                        if ($pricingResult['online_price_used']) {
                            $this->order->pricing_type = 'online';
                        }

                        $totalTax = $totalTax + $taxPrice;
                        $i++;
                    }
                }


                if (!blank($itemsArray)) {
                    OrderItem::insert($itemsArray);
                }

                $this->order->order_serial_no = date('dmy') . $this->order->id;
                $this->order->total_tax = $totalTax;
                $this->order->sgst = $totalTax / 2;
                $this->order->cgst = $totalTax / 2;
                $this->order->discount_type = $request->discount_type ?? null;
                $this->order->discount_value = $request->discount_value ?? null;
                $this->order->subtotal = $actualOrderSubtotal;
                $this->order->total = $actualOrderSubtotal - $orderDiscount + $totalTax + ($request->delivery_charge ?? 0) + ($request->extra_charge ?? 0) + (float) ($request->round_off ?? 0);
                
                $currentTime = Carbon::now();
                $endTime = $currentTime->copy()->addMinutes((int) Settings::group('site')->get('site_food_preparation_time'));
                $start = $currentTime->format('H:i');
                $end = $endTime->format('H:i');
                $this->order->delivery_time = $request->delivery_time ?: "$start - $end";
                $this->order->save();

                $payments = json_decode($request->payments ?? '[]');
                if (!empty($payments)) {
                    foreach ($payments as $payment) {
                        \App\Models\Payment::create([
                            'order_id'       => $this->order->id,
                            'branch_id'      => $this->order->branch_id,
                            'payment_method' => $payment->payment_method,
                            'amount'         => $payment->amount,
                            'transaction_no' => $payment->transaction_no ?? null,
                            'type'           => 'payment',
                            'status'         => 'completed',
                            'created_by'     => \Illuminate\Support\Facades\Auth::id()
                        ]);
                    }
                } else if ($request->pos_payment_method) {
                    \App\Models\Payment::create([
                        'order_id'       => $this->order->id,
                        'branch_id'      => $this->order->branch_id,
                        'payment_method' => $request->pos_payment_method,
                        'amount'         => $this->order->total,
                        'transaction_no' => $request->pos_payment_note,
                        'type'           => 'payment',
                        'status'         => 'completed',
                        'created_by'     => \Illuminate\Support\Facades\Auth::id()
                    ]);
                }
            });

            try {
                app(\App\Services\PrintJobService::class)->dispatchForOrder($this->order);
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::error("POS Print Job dispatch failed: " . $e->getMessage());
            }

            return $this->order;
        } catch (Exception $exception) {
            DB::rollBack();
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }


    /**
     * @throws Exception
     */
    public function tableOrderStore(TableOrderRequest $request): object
    {
        try {
            DB::transaction(function () use ($request) {
                if ($request->has('uuid') && !empty($request->uuid)) {
                    $existingOrder = FrontendOrder::where('uuid', $request->uuid)->first();
                    if ($existingOrder) {
                        $this->order = $existingOrder;
                        return $existingOrder;
                    }
                }
                $this->order = FrontendOrder::create(
                    $request->validated() + [
                        'uuid' => $request->uuid ?? null,
                        'device_id' => $request->device_id ?? null,
                        'offline_created_at' => $request->offline_created_at ?? null,
                        'user_id' => $request->customer_id ?? 2,
                        'status' => OrderStatus::PENDING,
                        'order_datetime' => date('Y-m-d H:i:s'),
                        'preparation_time' => Settings::group('site')->get('site_food_preparation_time')
                    ]
                );

                $i = 0;
                $totalTax = 0;
                $itemsArray = [];
                $requestItems = json_decode($request->items);
                $items = Item::get()->pluck('tax_id', 'id');
                $taxes = AppLibrary::pluck(Tax::get(), 'obj', 'id');

                $orderDiscount = $request->discount ?? 0;
                $orderSubtotal = $request->subtotal ?? 0;

                if (!blank($requestItems)) {
                    $orderTimestamp = now();
                    foreach ($requestItems as $item) {
                        $taxId = isset($items[$item->item_id]) ? $items[$item->item_id] : 0;
                        $taxName = isset($taxes[$taxId]) ? $taxes[$taxId]->name : null;
                        $taxRate = isset($taxes[$taxId]) ? $taxes[$taxId]->tax_rate : 0;
                        $taxType = isset($taxes[$taxId]) ? $taxes[$taxId]->type : TaxType::FIXED;
                        
                        $itemDiscount = 0;
                        if ($orderSubtotal > 0 && $orderDiscount > 0) {
                            $itemProportion = $item->total_price / $orderSubtotal;
                            $itemDiscount = $orderDiscount * $itemProportion;
                        }
                        $itemBaseAfterDiscount = $item->total_price - $itemDiscount;
                        
                        $taxPrice = $taxType === TaxType::FIXED ? $taxRate : ($itemBaseAfterDiscount * $taxRate) / 100;
                        $itemsArray[$i] = [
                            'order_id' => $this->order->id,
                            'branch_id' => $item->branch_id,
                            'item_id' => $item->item_id,
                            'quantity' => $item->quantity,
                            'discount' => (float) $item->discount + $itemDiscount,
                            'tax_name' => $taxName,
                            'tax_rate' => $taxRate,
                            'tax_type' => $taxType,
                            'tax_amount' => $taxPrice,
                            'price' => $item->item_price,
                            'item_variations' => json_encode($item->item_variations),
                            'item_extras' => json_encode($item->item_extras),
                            'instruction' => $item->instruction,
                            'item_variation_total' => $item->item_variation_total,
                            'item_extra_total' => $item->item_extra_total,
                            'total_price' => $item->total_price,
                            'created_at' => $orderTimestamp,
                            'updated_at' => $orderTimestamp,
                        ];
                        $totalTax = $totalTax + $taxPrice;
                        $i++;
                    }
                }

                if (!blank($itemsArray)) {
                    OrderItem::insert($itemsArray);
                }

                $this->order->order_serial_no = date('dmy') . $this->order->id;
                $this->order->total_tax = $totalTax;
                $this->order->sgst = $totalTax / 2;
                $this->order->cgst = $totalTax / 2;
                $this->order->discount_type = $request->discount_type ?? null;
                $this->order->discount_value = $request->discount_value ?? null;
                $this->order->subtotal = $request->subtotal ?? 0;
                $this->order->total = ($request->subtotal ?? 0) - ($request->discount ?? 0) + $totalTax + ($request->delivery_charge ?? 0);
                $currentTime = Carbon::now();
                $endTime = $currentTime->copy()->addMinutes((int) Settings::group('site')->get('site_food_preparation_time'));
                $start = $currentTime->format('H:i');
                $end = $endTime->format('H:i');
                $this->order->delivery_time = "$start - $end";
                $this->order->save();

                $payments = json_decode($request->payments ?? '[]');
                if (!empty($payments)) {
                    foreach ($payments as $payment) {
                        \App\Models\Payment::create([
                            'order_id'       => $this->order->id,
                            'branch_id'      => $this->order->branch_id,
                            'payment_method' => $payment->payment_method,
                            'amount'         => $payment->amount,
                            'transaction_no' => $payment->transaction_no ?? null,
                            'type'           => 'payment',
                            'status'         => 'completed',
                            'created_by'     => \Illuminate\Support\Facades\Auth::id()
                        ]);
                    }
                }

                SendOrderGotMail::dispatch(['order_id' => $this->order->id]);
                SendOrderGotSms::dispatch(['order_id' => $this->order->id]);
                SendOrderGotPush::dispatch(['order_id' => $this->order->id]);
            });
            return $this->order;
        } catch (Exception $exception) {
            DB::rollBack();
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function show(Order $order, $auth = false): Order|array
    {
        try {
            if ($auth) {
                if ($order->user_id == Auth::user()->id) {
                    return $order;
                } else {
                    return [];
                }
            } else {
                return $order;
            }
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function orderDetails(User $user, Order $order): Order|array
    {
        try {
            if ($order->user_id == $user->id) {
                return $order->load('transaction', 'orderItems', 'branch', 'user');
            } else {
                return [];
            }
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }


    /**
     * @throws Exception
     */
    public function changeStatus(Order $order, $auth = false, OrderStatusRequest $request): Order|array
    {
        try {
            if ($auth) {
                if ($order->user_id == Auth::user()->id) {
                    if ($request->reason) {
                        $order->reason = $request->reason;
                    }

                    if ($request->status == OrderStatus::REJECTED || $request->status == OrderStatus::CANCELED) {
                        if ($order->transaction) {
                            app(PaymentService::class)->cashBack(
                                $order,
                                'credit',
                                rand(111111111111111, 99999999999999)
                            );
                        }
                    }
                    $order->status = $request->status;
                    $order->save();
                }
            } else {
                if ($request->status == OrderStatus::REJECTED || $request->status == OrderStatus::CANCELED) {
                    $request->validate([
                        'reason' => 'nullable|max:700',
                    ]);

                    if ($request->reason) {
                        $order->reason = $request->reason;
                    }

                    if ($order->transaction) {
                        app(PaymentService::class)->cashBack(
                            $order,
                            'credit',
                            rand(111111111111111, 99999999999999)
                        );
                    }
                }
                $order->status = $request->status;
                $order->save();

                if ($order->order_type == OrderType::DINING_TABLE && ($order->status == OrderStatus::REJECTED || $order->status == OrderStatus::CANCELED)) {
                    $table_session_id = $order->orderItems()->first()?->table_session_id;
                    if ($table_session_id) {
                        \App\Models\TableSession::where('id', $table_session_id)->update(['status' => 'closed']);
                    }
                }
            }
            return $order;
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function changePaymentStatus(Order $order, $auth = false, PaymentStatusRequest $request): Order|array
    {
        try {
            if ($auth) {
                if ($order->user_id == Auth::user()->id) {
                    $order->payment_status = $request->payment_status;
                    $order->save();
                    return $order;
                } else {
                    return [];
                }
            } else {
                $order->payment_status = $request->payment_status;
                if ($request->has('pos_payment_method')) {
                    $order->pos_payment_method = $request->pos_payment_method;
                }
                $order->save();
                return $order;
            }
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }


    public function tokenCreate(Order $order, $auth = false, TableOrderTokenRequest $request): Order|array
    {
        try {
            if ($auth) {
                if ($order->user_id == Auth::user()->id) {
                    $order->token = $request->token;
                    $order->save();
                    return $order;
                } else {
                    return [];
                }
            } else {
                $order->token = $request->token;
                $order->save();
                return $order;
            }
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    public function changeDiscount(Order $order, $auth = false, TableOrderDiscountRequest $request): Order|array
    {
        try {
            if ($auth) {
                if ($order->user_id !== Auth::user()->id) {
                    return [];
                }
            }

            // Ensure discount isn't larger than the subtotal
            if ($request->discount > $order->subtotal) {
                throw new Exception("Discount cannot exceed the subtotal amount.", 422);
            }

            $order->discount = $request->discount;
            $order->discount_type = $request->discount_type ?? null;
            $order->discount_value = $request->discount_value ?? null;
            
            $totalTax = 0;
            if ($order->subtotal > 0) {
                foreach($order->orderItems as $item) {
                    $itemProportion = $item->total_price / $order->subtotal;
                    $itemDiscount = $order->discount * $itemProportion;
                    $itemBaseAfterDiscount = $item->total_price - $itemDiscount;

                    $taxRate = $item->tax_rate;
                    $taxType = $item->tax_type;
                    
                    $taxPrice = $taxType === TaxType::FIXED ? $taxRate : ($itemBaseAfterDiscount * $taxRate) / 100;
                    
                    $item->tax_amount = $taxPrice;
                    $item->save();
                    
                    $totalTax += $taxPrice;
                }
            }
            
            $order->total_tax = $totalTax;
            $order->sgst = $totalTax / 2;
            $order->cgst = $totalTax / 2;

            $order->total = ($order->subtotal + $order->total_tax + $order->delivery_charge + ($order->extra_charge ?? 0) + (float) ($order->round_off ?? 0)) - $order->discount;
            $order->save();

            return $order->load('transaction', 'orderItems', 'branch', 'user');
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    public function changeDeliveryTime(Order $order, $auth = false, \App\Http\Requests\TableOrderDeliveryTimeRequest $request): Order|array
    {
        try {
            if ($auth) {
                if ($order->user_id !== Auth::user()->id) {
                    return [];
                }
            }

            $order->delivery_time = $request->delivery_time;
            $order->save();

            return $order;
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function destroy(Order $order, string $reason = null)
    {
        try {
            DB::transaction(function () use ($order, $reason) {
                if ($reason) {
                    $order->void_reason = $reason;
                    $order->void_by = \Illuminate\Support\Facades\Auth::id();
                    $order->void_at = now();
                    $order->save();
                }
                $order->payments()?->delete();
                $order->address()?->delete();
                $order->orderItems()?->delete();
                $order->delete();
            });
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            DB::rollBack();
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }


    public function salesReportOverview(Request $request)
    {
        try {
            $requests = $request->all();
            $orderColumn = $request->get('order_column') ?? 'id';
            $orderType = $request->get('order_by') ?? 'desc';

            $orders = Order::with('transaction', 'orderItems', 'payments')->where(function ($query) use ($requests) {
                if (isset($requests['from_date']) && isset($requests['to_date'])) {
                    $first_date = Date('Y-m-d', strtotime($requests['from_date']));
                    $last_date = Date('Y-m-d', strtotime($requests['to_date']));
                    $query->whereDate('order_datetime', '>=', $first_date)->whereDate(
                        'order_datetime',
                        '<=',
                        $last_date
                    );
                }
                foreach ($requests as $key => $request) {
                    if (in_array($key, $this->orderFilter)) {
                        if ($key === "status") {
                            $query->where($key, (int) $request);
                        } else if ($key === 'payment_method') {
                            if ((int) $request > 0) {
                                if ((int) $request === 1) {
                                    $query->where('payment_method', 1)->where('pos_payment_method', null)->whereDoesntHave('transaction');
                                } else {
                                    $paymentGateway = PaymentGateway::findOrFail((int) $request);
                                    $query->whereHas('transaction', function ($q) use ($paymentGateway) {
                                        $q->where('payment_method', $paymentGateway->slug);
                                    });
                                }
                            } else {
                                $query->where('pos_payment_method', abs((int) $request));
                            }
                        } else if ($key === 'source') {
                            $query->where($key, $request);
                        } else {
                            $query->where($key, 'like', '%' . $request . '%');
                        }
                    }

                    if (in_array($key, $this->exceptFilter)) {
                        $explodes = explode('|', $request);
                        if (is_array($explodes)) {
                            foreach ($explodes as $explode) {
                                $query->where('order_type', '!=', $explode);
                            }
                        }
                    }
                }
            })->orderBy($orderColumn, $orderType)->get();
            $salesReportArray = [];

            $paymentSummary = [];

            foreach ($orders as $order) {
                $taxable = 0;
                $nonTaxable = 0;

                // Load orderItems if not already loaded (they are loaded on line 751)
                foreach ($order->orderItems as $item) {
                    if ($item->tax_amount > 0) {
                        $taxable += $item->total_price; // User confirmed: Taxable = basic price
                    } else {
                        $nonTaxable += $item->total_price;
                    }
                }

                $payments = [];
                if ($order->payments && $order->payments->count() > 0) {
                    // Only include active (non-voided) payment records
                    $activePayments = $order->payments->where('status', '!=', 'voided');
                    $targetPayments = $activePayments->count() > 0 ? $activePayments : $order->payments;
                    foreach ($targetPayments as $split) {
                        $payments[] = [
                            'method' => $this->normalizePaymentMethodLabel($split->payment_method),
                            'amount' => $split->amount,
                            'proportion' => $order->total > 0 ? $split->amount / $order->total : 0
                        ];
                    }
                } else {
                    $method = $order->pos_payment_method ?: $order->payment_method;
                    $payments[] = [
                        'method' => $this->normalizePaymentMethodLabel($method),
                        'amount' => $order->total,
                        'proportion' => 1
                    ];
                }

                foreach ($payments as $payment) {
                    $methodKey = $payment['method'];
                    if (!isset($paymentSummary[$methodKey])) {
                        $paymentSummary[$methodKey] = [
                            'taxable' => 0,
                            'non_taxable' => 0,
                            'basic' => 0,
                            'discount' => 0,
                            'sgst' => 0,
                            'cgst' => 0,
                            'round_off' => 0,
                            'total' => 0
                        ];
                    }
                    $prop = $payment['proportion'];
                    $paymentSummary[$methodKey]['taxable'] += $taxable * $prop;
                    $paymentSummary[$methodKey]['non_taxable'] += $nonTaxable * $prop;
                    $paymentSummary[$methodKey]['basic'] += $order->subtotal * $prop;
                    $paymentSummary[$methodKey]['discount'] += $order->discount * $prop;
                    $paymentSummary[$methodKey]['sgst'] += $order->sgst * $prop;
                    $paymentSummary[$methodKey]['cgst'] += $order->cgst * $prop;
                    $paymentSummary[$methodKey]['round_off'] += $order->round_off * $prop;
                    $paymentSummary[$methodKey]['total'] += $payment['amount']; // use exact amount for total
                }
            }

            // Format the payment summary array
            $formattedPaymentSummary = [];
            foreach ($paymentSummary as $key => $summary) {
                $formattedPaymentSummary[$key] = [
                    'taxable' => AppLibrary::flatAmountFormat($summary['taxable']),
                    'non_taxable' => AppLibrary::flatAmountFormat($summary['non_taxable']),
                    'basic' => AppLibrary::flatAmountFormat($summary['basic']),
                    'discount' => AppLibrary::flatAmountFormat($summary['discount']),
                    'sgst' => AppLibrary::flatAmountFormat($summary['sgst']),
                    'cgst' => AppLibrary::flatAmountFormat($summary['cgst']),
                    'round_off' => AppLibrary::flatAmountFormat($summary['round_off']),
                    'total' => AppLibrary::flatAmountFormat($summary['total'])
                ];
            }

            $totalTaxable = 0;
            $totalNonTaxable = 0;
            $totalBasic = 0;
            $totalDiscount = 0;
            $totalSgst = 0;
            $totalCgst = 0;
            $totalRoundOff = 0;
            $totalAmount = 0;

            foreach ($paymentSummary as $summary) {
                $totalTaxable += $summary['taxable'];
                $totalNonTaxable += $summary['non_taxable'];
                $totalBasic += $summary['basic'];
                $totalDiscount += $summary['discount'];
                $totalSgst += $summary['sgst'];
                $totalCgst += $summary['cgst'];
                $totalRoundOff += $summary['round_off'];
                $totalAmount += $summary['total'];
            }

            $salesReportArray['global_totals'] = [
                'taxable' => AppLibrary::currencyAmountFormat($totalTaxable),
                'non_taxable' => AppLibrary::currencyAmountFormat($totalNonTaxable),
                'basic' => AppLibrary::currencyAmountFormat($totalBasic),
                'discount' => AppLibrary::currencyAmountFormat($totalDiscount),
                'sgst' => AppLibrary::currencyAmountFormat($totalSgst),
                'cgst' => AppLibrary::currencyAmountFormat($totalCgst),
                'round_off' => AppLibrary::currencyAmountFormat($totalRoundOff),
                'total' => AppLibrary::currencyAmountFormat($totalAmount)
            ];

            $salesReportArray['total_orders'] = $orders->count();
            $salesReportArray['total_earnings'] = AppLibrary::currencyAmountFormat($orders->sum('total'));
            $salesReportArray['total_discounts'] = AppLibrary::currencyAmountFormat($orders->sum('discount'));
            $salesReportArray['total_taxes'] = AppLibrary::currencyAmountFormat($orders->sum('total_tax'));
            $salesReportArray['total_sgst'] = AppLibrary::currencyAmountFormat($orders->sum('sgst'));
            $salesReportArray['total_cgst'] = AppLibrary::currencyAmountFormat($orders->sum('cgst'));
            $salesReportArray['total_delivery_charges'] = AppLibrary::currencyAmountFormat($orders->sum('delivery_charge'));
            $salesReportArray['total_extra_charges'] = AppLibrary::currencyAmountFormat($orders->sum('extra_charge'));
            $salesReportArray['payment_summary'] = $formattedPaymentSummary;

            return $salesReportArray;
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    /**
     * Normalize a raw payment method value (integer enum or string alias) to
     * a canonical display label for the Sales Summary grouping.
     *
     * POS integer enum:  1 = Cash, 2 = Card, 3 = UPI/QR (Mobile Banking), 4 = Other
     * String aliases handled case-insensitively.
     */
    private function normalizePaymentMethodLabel($method): string
    {
        // Cast to string for uniform handling
        $raw = strtolower(trim((string) $method));

        // Integer enum mapping (posPaymentMethodEnum: 1=CASH, 2=CARD, 3=MOBILE_BANKING, 4=OTHER)
        $intMap = [
            '1' => 'Cash',
            '2' => 'Card',
            '3' => 'UPI/QR',
            '4' => 'Other',
        ];
        if (isset($intMap[$raw])) {
            return $intMap[$raw];
        }

        // String alias mapping (case-insensitive)
        if (in_array($raw, ['cash', 'cod', 'cash_on_delivery', 'cash on delivery'])) {
            return 'Cash';
        }
        if (in_array($raw, ['upi', 'upi/qr', 'upi_qr', 'mobile_banking', 'mobile banking', 'mfs', 'qr', 'bhim', 'gpay', 'phonepay', 'paytm'])) {
            return 'UPI/QR';
        }
        if (in_array($raw, ['card', 'credit_card', 'credit card', 'debit_card', 'debit card', 'visa', 'mastercard'])) {
            return 'Card';
        }
        if (in_array($raw, ['split', 'split_payment', 'split payment'])) {
            return 'Split Payment';
        }

        // Unknown / null / empty → Other
        if ($raw === '' || $raw === 'null' || $raw === '0') {
            return 'Other';
        }

        return 'Other';
    }

    /**
     * @throws Exception
     */
    public function changeTable(Order $order, Request $request): Order
    {
        try {
            $newTableId = $request->dining_table_id;
            
            // 1. Get the current active TableSession for the order items
            $firstItem = $order->orderItems()->first();
            if ($firstItem && $firstItem->table_session_id) {
                $session = \App\Models\TableSession::find($firstItem->table_session_id);
                if ($session) {
                    // Check if there is already an active session on the new table
                    $targetSession = \App\Models\TableSession::where('dining_table_id', $newTableId)
                        ->where('branch_id', $order->branch_id)
                        ->where('status', '!=', 'closed')
                        ->first();
                        
                    if ($targetSession && $targetSession->id !== $session->id) {
                        // Merge order items into the target session
                        \App\Models\OrderItem::where('table_session_id', $session->id)
                            ->update(['table_session_id' => $targetSession->id]);
                        
                        // Close or delete the old session
                        $session->delete();
                    } else {
                        // Move the current session to the new table
                        $session->dining_table_id = $newTableId;
                        $session->save();
                    }
                }
            }
            
            // 2. Update the order's dining table id
            $order->dining_table_id = $newTableId;
            $order->save();
            
            return $order;
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }
}
