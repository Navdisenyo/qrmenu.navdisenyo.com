<?php

namespace App\Services;

use Exception;
use Carbon\Carbon;
use App\Models\Tax;
use App\Models\Item;
use App\Models\TableSession;
use App\Models\OrderItem;
use App\Models\Order;
use App\Models\FrontendOrder;
use App\Enums\TaxType;
use App\Enums\OrderStatus;
use App\Libraries\AppLibrary;
use App\Events\SendOrderGotSms;
use App\Events\SendOrderGotMail;
use App\Events\SendOrderGotPush;
use App\Events\TableOrderUpdated;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use App\Models\OrderAuditLog;
use App\Libraries\QueryExceptionLibrary;
use Dipokhalder\Settings\Facades\Settings;

class TableSessionService
{
    /**
     * @throws Exception
     */
    public function showOrCreate($table_id, $branch_id)
    {
        try {
            $session = TableSession::where('dining_table_id', $table_id)
                ->where('branch_id', $branch_id)
                ->where('status', '!=', 'closed')
                ->latest()
                ->first();

            if (!$session) {
                // Generate a unique 8-character session code
                $sessionCode = strtoupper(substr(md5(time() . mt_rand()), 0, 8));

                $session = TableSession::create([
                    'branch_id' => $branch_id,
                    'dining_table_id' => $table_id,
                    'session_code' => $sessionCode,
                    'status' => 'open',
                    'subtotal' => 0,
                    'total_tax' => 0,
                    'discount' => 0,
                    'total' => 0,
                ]);
            }

            return $session->load('orderItems.product', 'diningTable', 'branch');
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function addItem(TableSession $session, $request)
    {
        try {
            if ($session->status === 'closed') {
                throw new Exception('Cannot add items to a strictly paid/closed session.', 422);
            }

            DB::transaction(function () use ($session, $request) {
                $itemModel = Item::find($request->item_id);
                if (!$itemModel)
                    throw new Exception('Item not found', 404);

                $taxId = $itemModel->tax_id;
                $taxName = null;
                $taxRate = 0;
                $taxType = TaxType::FIXED;
                $taxPrice = 0;

                if ($taxId) {
                    $tax = Tax::find($taxId);
                    if ($tax) {
                        $taxName = $tax->name;
                        $taxRate = $tax->tax_rate;
                        $taxType = $tax->type;
                        $taxPrice = $taxType === TaxType::FIXED ? $taxRate : ($request->total_price * $taxRate) / 100;
                    }
                }

                // Append item to the open session
                OrderItem::create([
                    'table_session_id' => $session->id,
                    'branch_id' => $session->branch_id,
                    'item_id' => $request->item_id,
                    'quantity' => $request->quantity,
                    'discount' => (float) $request->discount,
                    'tax_name' => $taxName,
                    'tax_rate' => $taxRate,
                    'tax_type' => $taxType,
                    'tax_amount' => $taxPrice,
                    'price' => $request->item_price,
                    'item_variations' => $request->item_variations ? json_encode($request->item_variations) : null,
                    'item_extras' => $request->item_extras ? json_encode($request->item_extras) : null,
                    'instruction' => $request->instruction,
                    'item_variation_total' => $request->item_variation_total,
                    'item_extra_total' => $request->item_extra_total,
                    'total_price' => $request->total_price,
                ]);

                $this->recalculateSession($session);
            });

            $branch = \App\Models\Branch::find($session->branch_id);
            if ($branch && $branch->is_auto_print_enabled == \App\Enums\SwitchBox::ON && ($request->source ?? null) != \App\Enums\Source::POS) {
                try {
                    app(\App\Services\PrintJobService::class)->dispatchForTableSession($session);
                } catch (\Exception $e) {
                    Log::error("KOT Print Job dispatch failed: " . $e->getMessage());
                }
            }

            try {
                event(new TableOrderUpdated($session->branch_id, 'table_updated', [
                    'table_id' => $session->dining_table_id,
                    'session_id' => $session->id
                ]));
            } catch (\Exception $e) {
                Log::error("Broadcasting failed: " . $e->getMessage());
            }

            return $session->load('orderItems.product');
        } catch (Exception $exception) {
            DB::rollBack();
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function addItemsBatch($table_id, $branch_id, $request)
    {
        try {
            DB::transaction(function () use ($table_id, $branch_id, $request, &$session) {
                // Fetch or Create Session
                $session = TableSession::where('dining_table_id', $table_id)
                    ->where('branch_id', $branch_id)
                    ->where('status', '!=', 'closed')
                    ->latest()
                    ->first();

                if (!$session) {
                    $sessionCode = strtoupper(substr(md5(time() . mt_rand()), 0, 8));
                    $session = TableSession::create([
                        'branch_id' => $branch_id,
                        'dining_table_id' => $table_id,
                        'session_code' => $sessionCode,
                        'status' => 'open',
                        'subtotal' => 0,
                        'total_tax' => 0,
                        'discount' => 0,
                        'total' => 0,
                    ]);

                    // Generate Companion Order so it appears in the admin table-orders dashboard immediately
                    $order = FrontendOrder::create([
                        'order_serial_no' => $sessionCode,
                        'token'           => substr(str_shuffle('0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ'), 1, 6),
                        'user_id'         => $request->customer_id ?? 2,
                        'branch_id'       => $branch_id,
                        'dining_table_id' => $table_id,
                        'subtotal'        => 0,
                        'discount'        => 0,
                        'delivery_charge' => 0,
                        'total_tax'       => 0,
                        'total'           => 0,
                        'order_type'      => \App\Enums\OrderType::DINING_TABLE,
                        'order_datetime'  => date('Y-m-d H:i:s'),
                        'preparation_time'=> Settings::group('site')->get('site_food_preparation_time') ?? 15,
                        'is_advance_order'=> \App\Enums\Ask::NO,
                        'payment_method'  => $request->payment_method ?? \App\Enums\PaymentGateway::CASH_ON_DELIVERY,
                        'payment_status'  => \App\Enums\PaymentStatus::UNPAID,
                        'status'          => OrderStatus::ACCEPT,
                        'source'          => \App\Enums\Source::WEB,
                        'pos_payment_method' => $request->pos_payment_method ?? null,
                        'pos_payment_note'=> 'Running Table Session',
                    ]);
                    $order->order_serial_no = date('dmy') . $order->id;
                    $order->save();

                    $current_order_id = $order->id;
                } else {
                    $order = FrontendOrder::where('dining_table_id', $table_id)
                        ->where('order_type', \App\Enums\OrderType::DINING_TABLE)
                        ->whereHas('orderItems', function ($query) use ($session) {
                            $query->where('table_session_id', $session->id);
                        })
                        ->latest()
                        ->first();

                    if (!$order) {
                        $order = FrontendOrder::create([
                            'order_serial_no' => $session->session_code,
                            'token'           => substr(str_shuffle('0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ'), 1, 6),
                            'user_id'         => $request->customer_id ?? 2,
                            'branch_id'       => $branch_id,
                            'dining_table_id' => $table_id,
                            'subtotal'        => $session->subtotal,
                            'discount'        => $session->discount,
                            'delivery_charge' => 0,
                            'total_tax'       => $session->total_tax,
                            'total'           => $session->total,
                            'order_type'      => \App\Enums\OrderType::DINING_TABLE,
                            'order_datetime'  => date('Y-m-d H:i:s'),
                            'preparation_time'=> Settings::group('site')->get('site_food_preparation_time') ?? 15,
                            'is_advance_order'=> \App\Enums\Ask::NO,
                            'payment_method'  => $request->payment_method ?? \App\Enums\PaymentGateway::CASH_ON_DELIVERY,
                            'payment_status'  => \App\Enums\PaymentStatus::UNPAID,
                            'status'          => OrderStatus::ACCEPT,
                            'source'          => \App\Enums\Source::WEB,
                            'pos_payment_method' => $request->pos_payment_method ?? null,
                            'pos_payment_note'=> 'Running Table Session',
                        ]);
                        $order->order_serial_no = date('dmy') . $order->id;
                        $order->save();
                    } else {
                        // Update payment method if provided (user may re-submit with a different selection)
                        if ($request->pos_payment_method) {
                            $order->update(['pos_payment_method' => $request->pos_payment_method]);
                        }
                    }

                    $current_order_id = $order ? $order->id : null;
                }

                $requestItems = json_decode($request->items);
                if (!blank($requestItems)) {
                    $itemsArray = [];
                    $i = 0;
                    $items = Item::get()->pluck('tax_id', 'id');
                    $taxes = AppLibrary::pluck(Tax::get(), 'obj', 'id');

                    $kotTimestamp = now();
                    foreach ($requestItems as $item) {
                        $taxId = isset($items[$item->item_id]) ? $items[$item->item_id] : 0;
                        $taxName = isset($taxes[$taxId]) ? $taxes[$taxId]->name : null;
                        $taxRate = isset($taxes[$taxId]) ? $taxes[$taxId]->tax_rate : 0;
                        $taxType = isset($taxes[$taxId]) ? $taxes[$taxId]->type : TaxType::FIXED;
                        $taxPrice = $taxType === TaxType::FIXED ? $taxRate : ($item->total_price * $taxRate) / 100;

                        $itemsArray[$i] = [
                            'table_session_id' => $session->id,
                            'order_id' => $current_order_id,
                            'branch_id' => $item->branch_id,
                            'item_id' => $item->item_id,
                            'quantity' => $item->quantity,
                            'discount' => (float) $item->discount,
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
                            'created_at' => $kotTimestamp,
                            'updated_at' => $kotTimestamp,
                        ];
                        $i++;
                    }

                    if (!blank($itemsArray)) {
                        OrderItem::insert($itemsArray);
                    }
                }

                $this->recalculateSession($session);
            });

            if ($session) {
                $branch = \App\Models\Branch::find($session->branch_id);
                if ($branch && $branch->is_auto_print_enabled == \App\Enums\SwitchBox::ON && ($request->source ?? null) != \App\Enums\Source::POS) {
                    try {
                        app(\App\Services\PrintJobService::class)->dispatchForTableSession($session);
                    } catch (\Exception $e) {
                        Log::error("KOT Print Job batch dispatch failed: " . $e->getMessage());
                    }
                }
            }

            try {
                event(new TableOrderUpdated($branch_id, 'kot_generated', [
                    'table_id' => $table_id,
                    'session_id' => $session->id,
                    'order_id' => $current_order_id
                ]));
            } catch (\Exception $e) {
                Log::error("Broadcasting failed: " . $e->getMessage());
            }

            return $session->load('orderItems.product');
        } catch (Exception $exception) {
            DB::rollBack();
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }


    /**
     * @throws Exception
     */
    public function syncItemsBatch($table_id, $branch_id, $request)
    {
        try {
            DB::transaction(function () use ($table_id, $branch_id, $request, &$session) {
                // Fetch or Create Session
                $session = TableSession::where('dining_table_id', $table_id)
                    ->where('branch_id', $branch_id)
                    ->where('status', '!=', 'closed')
                    ->latest()
                    ->first();

                if (!$session) {
                    $sessionCode = strtoupper(substr(md5(time() . mt_rand()), 0, 8));
                    $session = TableSession::create([
                        'branch_id' => $branch_id,
                        'dining_table_id' => $table_id,
                        'session_code' => $sessionCode,
                        'status' => 'open',
                        'subtotal' => 0,
                        'total_tax' => 0,
                        'discount' => 0,
                        'total' => 0,
                    ]);

                    // Generate Companion Order so it appears in the admin table-orders dashboard immediately
                    $order = FrontendOrder::create([
                        'order_serial_no' => $sessionCode,
                        'token' => substr(str_shuffle('0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ'), 1, 6),
                        'user_id' => $request->customer_id ?? 2,
                        'branch_id' => $branch_id,
                        'dining_table_id' => $table_id,
                        'subtotal' => 0,
                        'discount' => 0,
                        'delivery_charge' => 0,
                        'total_tax' => 0,
                        'total' => 0,
                        'order_type' => \App\Enums\OrderType::DINING_TABLE,
                        'order_datetime' => date('Y-m-d H:i:s'),
                        'preparation_time' => Settings::group('site')->get('site_food_preparation_time') ?? 15,
                        'is_advance_order' => \App\Enums\Ask::NO,
                        'payment_method' => $request->payment_method ?? \App\Enums\PaymentGateway::CASH_ON_DELIVERY,
                        'payment_status' => \App\Enums\PaymentStatus::UNPAID,
                        'status' => OrderStatus::ACCEPT,
                        'source' => \App\Enums\Source::WEB,
                        'pos_payment_note' => 'Running Table Session',
                    ]);
                    $order->order_serial_no = date('dmy') . $order->id;
                    $order->save();

                    $current_order_id = $order->id;
                } else {
                    // Delete existing items to sync
                    OrderItem::where('table_session_id', $session->id)->delete();

                    $order = FrontendOrder::where('dining_table_id', $table_id)
                        ->where('order_type', \App\Enums\OrderType::DINING_TABLE)
                        ->whereHas('orderItems', function ($query) use ($session) {
                            $query->where('table_session_id', $session->id);
                        })
                        ->latest()
                        ->first();

                    if (!$order) {
                        $order = FrontendOrder::create([
                            'order_serial_no' => $session->session_code,
                            'token' => substr(str_shuffle('0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ'), 1, 6),
                            'user_id' => $request->customer_id ?? 2,
                            'branch_id' => $branch_id,
                            'dining_table_id' => $table_id,
                            'subtotal' => $session->subtotal,
                            'discount' => $session->discount,
                            'delivery_charge' => 0,
                            'total_tax' => $session->total_tax,
                            'total' => $session->total,
                            'order_type' => \App\Enums\OrderType::DINING_TABLE,
                            'order_datetime' => date('Y-m-d H:i:s'),
                            'preparation_time' => Settings::group('site')->get('site_food_preparation_time') ?? 15,
                            'is_advance_order' => \App\Enums\Ask::NO,
                            'payment_method' => $request->payment_method ?? \App\Enums\PaymentGateway::CASH_ON_DELIVERY,
                            'payment_status' => \App\Enums\PaymentStatus::UNPAID,
                            'status' => OrderStatus::ACCEPT,
                            'source' => \App\Enums\Source::WEB,
                            'pos_payment_note' => 'Running Table Session',
                        ]);
                        $order->order_serial_no = date('dmy') . $order->id;
                        $order->save();
                    }

                    $current_order_id = $order ? $order->id : null;
                }

                $requestItems = is_string($request->items) ? json_decode($request->items) : $request->items;
                if (!blank($requestItems)) {
                    $itemsArray = [];
                    $i = 0;
                    $items = Item::get()->pluck('tax_id', 'id');
                    $taxes = AppLibrary::pluck(Tax::get(), 'obj', 'id');

                    $kotTimestamp = now();
                    foreach ($requestItems as $item) {
                        // if object cast to array, if array use loosely
                        $itemObj = (object) $item;
                        $taxId = isset($items[$itemObj->item_id]) ? $items[$itemObj->item_id] : 0;
                        $taxName = isset($taxes[$taxId]) ? $taxes[$taxId]->name : null;
                        $taxRate = isset($taxes[$taxId]) ? $taxes[$taxId]->tax_rate : 0;
                        $taxType = isset($taxes[$taxId]) ? $taxes[$taxId]->type : TaxType::FIXED;
                        $taxPrice = $taxType === TaxType::FIXED ? $taxRate : ($itemObj->total_price * $taxRate) / 100;

                        $itemsArray[$i] = [
                            'table_session_id' => $session->id,
                            'order_id' => $current_order_id,
                            'branch_id' => $itemObj->branch_id ?? $branch_id,
                            'item_id' => $itemObj->item_id,
                            'quantity' => $itemObj->quantity,
                            'discount' => (float) $itemObj->discount,
                            'tax_name' => $taxName,
                            'tax_rate' => $taxRate,
                            'tax_type' => $taxType,
                            'tax_amount' => $taxPrice,
                            'price' => $itemObj->item_price,
                            'item_variations' => is_string($itemObj->item_variations) ? $itemObj->item_variations : json_encode($itemObj->item_variations),
                            'item_extras' => is_string($itemObj->item_extras) ? $itemObj->item_extras : json_encode($itemObj->item_extras),
                            'instruction' => $itemObj->instruction ?? null,
                            'item_variation_total' => $itemObj->item_variation_total,
                            'item_extra_total' => $itemObj->item_extra_total,
                            'total_price' => $itemObj->total_price,
                            'created_at' => $kotTimestamp,
                            'updated_at' => $kotTimestamp,
                        ];
                        $i++;
                    }

                    if (!blank($itemsArray)) {
                        OrderItem::insert($itemsArray);
                    }
                }

                $session->update([
                    'discount' => $request->discount ?? 0,
                ]);

                $this->recalculateSession($session);
            });

            return $session->load('orderItems.product');
        } catch (Exception $exception) {
            DB::rollBack();
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function updateItem(OrderItem $orderItem, $request)
    {
        try {
            if (Auth::check() && !in_array(Auth::user()->myrole, [
                \App\Enums\Role::ADMIN,
                \App\Enums\Role::BRANCH_MANAGER,
                \App\Enums\Role::STUFF,
                \App\Enums\Role::WAITER,
                \App\Enums\Role::POS_OPERATOR
            ])) {
                throw new Exception('Unauthorized to modify table order items.', 403);
            }

            $session = $orderItem->tableSession;
            if (!$session || in_array($session->status, ['paid', 'closed'])) {
                throw new Exception('Cannot modify items in a strictly paid or closed session.', 422);
            }

            $order = FrontendOrder::where('dining_table_id', $session->dining_table_id)
                    ->where('order_type', \App\Enums\OrderType::DINING_TABLE)
                    ->whereHas('orderItems', function ($query) use ($session) {
                        $query->where('table_session_id', $session->id);
                    })
                    ->latest()
                    ->first();
                    
            if ($order && in_array($order->status, [OrderStatus::DELIVERED, OrderStatus::CANCELED, OrderStatus::REJECTED])) {
                throw new Exception('Cannot modify items while order is in advanced state.', 422);
            }

            DB::transaction(function () use ($session, $orderItem, $request, $order) {
                if ($request->action === 'remove') {
                    $oldData = $orderItem->toArray();
                    $oldData['item_name'] = $orderItem->product?->name;
                    $oldData['cancelled_qty'] = $orderItem->quantity;

                    OrderAuditLog::create([
                        'branch_id' => $session->branch_id,
                        'user_id' => Auth::id(),
                        'order_id' => $order ? $order->id : null,
                        'table_session_id' => $session->id,
                        'order_item_id' => $orderItem->id,
                        'action_type' => 'item_removed',
                        'old_value' => $oldData,
                        'new_value' => null,
                        'reason' => $request->reason ?? null
                    ]);

                    // Fire KOT Cancellation
                    // If order is ACCEPT or earlier, we might not have printed KOT, 
                    // but we can generate a cancellation event anyway.
                    if ($order && !in_array($order->status, [OrderStatus::CANCELED, OrderStatus::REJECTED])) {
                        // Assuming you have a mechanism to print KOT. We'll emit an event or create a dummy log.
                        // For Native thermal / browser print, the frontend will detect the removed item.
                    }

                    $orderItem->delete();
                } elseif ($request->action === 'update_quantity') {
                    $oldQuantity = $orderItem->quantity;
                    $newQuantity = $request->quantity;

                    // Quick update quantity calculation logic
                    $unitPriceBeforeTax = $orderItem->total_price / $oldQuantity;
                    $unitTax = $orderItem->tax_amount / $oldQuantity;

                    if ($newQuantity < $oldQuantity) {
                        $oldData = [
                            'quantity' => $oldQuantity,
                            'item_name' => $orderItem->product?->name,
                            'price' => $orderItem->price,
                            'cancelled_qty' => $oldQuantity - $newQuantity
                        ];
                        $newData = ['quantity' => $newQuantity];

                        OrderAuditLog::create([
                            'branch_id' => $session->branch_id,
                            'user_id' => Auth::id(),
                            'order_id' => $order ? $order->id : null,
                            'table_session_id' => $session->id,
                            'order_item_id' => $orderItem->id,
                            'action_type' => 'qty_changed',
                            'old_value' => $oldData,
                            'new_value' => $newData,
                            'reason' => $request->reason ?? null
                        ]);
                    }

                    $orderItem->update([
                        'quantity' => $newQuantity,
                        'total_price' => $unitPriceBeforeTax * $newQuantity,
                        'tax_amount' => $unitTax * $newQuantity,
                        'instruction' => $request->instruction ?? $orderItem->instruction,
                    ]);
                }

                $this->recalculateSession($session);
            });

            try {
                event(new TableOrderUpdated($session->branch_id, 'table_updated', [
                    'table_id' => $session->dining_table_id,
                    'session_id' => $session->id
                ]));
            } catch (\Exception $e) {
                Log::error("Broadcasting failed: " . $e->getMessage());
            }

            return $session->fresh()->load('orderItems.product');
        } catch (Exception $exception) {
            DB::rollBack();
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function applyDiscount(TableSession $session, $request)
    {
        try {
            if ($session->status === 'closed') {
                throw new Exception('Cannot apply discount to a paid or closed session.', 422);
            }

            if ($request->discount > $session->subtotal) {
                throw new Exception("Discount cannot exceed the subtotal amount.", 422);
            }

            $session->update([
                'discount' => $request->discount,
                'total' => ($session->subtotal + $session->total_tax) - $request->discount
            ]);

            $orderItems = OrderItem::where('table_session_id', $session->id)->get();
            foreach ($orderItems as $item) {
                $itemDiscount = 0;
                if ($session->subtotal > 0 && $request->discount > 0) {
                    $itemProportion = $item->total_price / $session->subtotal;
                    $itemDiscount = $request->discount * $itemProportion;
                }
                // Because applyDiscount replaces the old session discount, we can't easily preserve item-specific discounts if they existed.
                // However, TableSessions usually only use session-level discounts.
                // We'll set the discount to the proportional amount.
                $item->update(['discount' => $itemDiscount]);
            }

            try {
                event(new TableOrderUpdated($session->branch_id, 'table_updated', [
                    'table_id' => $session->dining_table_id,
                    'session_id' => $session->id
                ]));
            } catch (\Exception $e) {
                Log::error("Broadcasting failed: " . $e->getMessage());
            }

            return $session->load('orderItems.product');
        } catch (Exception $exception) {
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function markPaidByTable($table_id, $branch_id, $request)
    {
        try {
            DB::transaction(function () use ($table_id, $branch_id, $request, &$session) {
                // Ensure latest updates from cart are synced first (this creates the session if it doesn't exist)
                $this->addItemsBatch($table_id, $branch_id, $request);

                // Fetch Session
                $session = TableSession::where('dining_table_id', $table_id)
                    ->where('branch_id', $branch_id)
                    ->where('status', '!=', 'closed')
                    ->latest()
                    ->first();

                if (!$session) {
                    throw new Exception('No open session found for this table.', 422);
                }

                // Refresh session and mark paid
                $session = $session->fresh();
                $this->markPaid($session, $request);
            });

            return Order::where('dining_table_id', $table_id)->latest()->first();
        } catch (Exception $exception) {
            DB::rollBack();
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    /**
     * @throws Exception
     */
    public function markPaid(TableSession $session, $request)
    {
        try {
            if ($session->status === 'closed') {
                throw new Exception('Session is already paid or closed.', 422);
            }

            DB::transaction(function () use ($session, $request) {
                // Find the companion Order based on the TableSession
                $order = FrontendOrder::where('dining_table_id', $session->dining_table_id)
                    ->where('payment_status', \App\Enums\PaymentStatus::UNPAID)
                    ->where('order_type', \App\Enums\OrderType::DINING_TABLE)
                    ->where('status', '!=', OrderStatus::DELIVERED)
                    ->latest()
                    ->first();

                if ($order) {
                    $currentTime = Carbon::now();
                    $endTime = $currentTime->copy()->addMinutes((int) Settings::group('site')->get('site_food_preparation_time'));
                    $start = $currentTime->format('H:i');
                    $end = $endTime->format('H:i');

                    $order->update([
                        'delivery_time' => "$start - $end",
                        'payment_method' => $request->payment_method ?? \App\Enums\PaymentGateway::CASH_ON_DELIVERY,
                        'payment_status' => \App\Enums\PaymentStatus::PAID,
                        'status' => OrderStatus::DELIVERED,
                        'pos_payment_method' => $request->pos_payment_method ?? $order->pos_payment_method,
                        'pos_payment_note' => $request->pos_payment_note ?? 'Paid via Running Table Session',
                        'pos_received_amount' => $request->pos_received_amount ?? $session->total,
                        'round_off' => $request->round_off ?? null,
                        'total' => $order->total + (float) ($request->round_off ?? 0)
                    ]);
                } else {
                    // Generate Official Order based on FrontendOrder table (fallback)
                    $order = FrontendOrder::create([
                        'order_serial_no' => 'tmp',
                        'token' => substr(str_shuffle('0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ'), 1, 6),
                        'user_id' => $request->customer_id ?? 2,
                        'branch_id' => $session->branch_id,
                        'dining_table_id' => $session->dining_table_id,
                        'subtotal' => $session->subtotal,
                        'discount' => $session->discount,
                        'delivery_charge' => 0,
                        'total_tax' => $session->total_tax,
                        'total' => $session->total + (float) ($request->round_off ?? 0),
                        'order_type' => \App\Enums\OrderType::DINING_TABLE,
                        'order_datetime' => date('Y-m-d H:i:s'),
                        'preparation_time' => Settings::group('site')->get('site_food_preparation_time') ?? 15,
                        'is_advance_order' => \App\Enums\Ask::NO,
                        'payment_method' => $request->payment_method ?? \App\Enums\PaymentGateway::CASH_ON_DELIVERY,
                        'payment_status' => \App\Enums\PaymentStatus::PAID,
                        'status' => OrderStatus::DELIVERED,
                        'source' => \App\Enums\Source::WEB,
                        'pos_payment_method' => $request->pos_payment_method ?? null,
                        'pos_payment_note' => $request->pos_payment_note ?? 'Paid via Running Table Session',
                        'pos_received_amount' => $request->pos_received_amount ?? $session->total,
                        'round_off' => $request->round_off ?? null
                    ]);

                    $order->order_serial_no = date('dmy') . $order->id;

                    $currentTime = Carbon::now();
                    $endTime = $currentTime->copy()->addMinutes((int) Settings::group('site')->get('site_food_preparation_time'));
                    $start = $currentTime->format('H:i');
                    $end = $endTime->format('H:i');
                    $order->delivery_time = "$start - $end";
                    $order->save();

                    // Assign the Official Order ID to all order items inside this session
                    OrderItem::where('table_session_id', $session->id)->update([
                        'order_id' => $order->id
                    ]);
                }

                $session->update([
                    'status' => 'paid',
                    'paid_at' => now(),
                ]);

                SendOrderGotMail::dispatch(['order_id' => $order->id]);
                SendOrderGotSms::dispatch(['order_id' => $order->id]);
                SendOrderGotPush::dispatch(['order_id' => $order->id]);
            });

            // Dispatch print job for invoice after companion order payment settles
            try {
                $finalOrder = Order::where('dining_table_id', $session->dining_table_id)
                    ->where('order_type', \App\Enums\OrderType::DINING_TABLE)
                    ->whereHas('orderItems', function ($query) use ($session) {
                        $query->where('table_session_id', $session->id);
                    })
                    ->latest()
                    ->first();
                if ($finalOrder) {
                    app(\App\Services\PrintJobService::class)->dispatchForOrder($finalOrder, 'invoice');
                }
            } catch (\Exception $e) {
                Log::error("Table Order Print Job final dispatch failed: " . $e->getMessage());
            }

            try {
                event(new TableOrderUpdated($session->branch_id, 'table_updated', [
                    'table_id' => $session->dining_table_id,
                    'session_id' => $session->id
                ]));
            } catch (\Exception $e) {
                Log::error("Broadcasting failed: " . $e->getMessage());
            }

            return $session->fresh();
        } catch (Exception $exception) {
            DB::rollBack();
            Log::info($exception->getMessage());
            throw new Exception(QueryExceptionLibrary::message($exception), 422);
        }
    }

    private function recalculateSession(TableSession $session)
    {
        $items = OrderItem::where('table_session_id', $session->id)->get();

        $subtotal = $items->sum('total_price');
        $totalTax = $items->sum('tax_amount');

        $status = $session->status === 'paid' ? 'open' : $session->status;

        $session->update([
            'status' => $status,
            'subtotal' => $subtotal,
            'total_tax' => $totalTax,
            'total' => ($subtotal + $totalTax) - $session->discount
        ]);

        // Sync total to the actual Order model so dashboard sees exact amount
        $order = FrontendOrder::where('dining_table_id', $session->dining_table_id)
            ->where('order_type', \App\Enums\OrderType::DINING_TABLE)
            ->whereHas('orderItems', function ($query) use ($session) {
                $query->where('table_session_id', $session->id);
            })
            ->latest()
            ->first();
        if ($order) {
            OrderItem::where('table_session_id', $session->id)->whereNull('order_id')->update(['order_id' => $order->id]);
            $updateData = [
                'subtotal' => $subtotal,
                'discount' => $session->discount,
                'total_tax' => $totalTax,
                'total' => ($subtotal + $totalTax) - $session->discount,
                'order_datetime' => date('Y-m-d H:i:s'),
            ];

            // If new total is more than previous total and it was PAID, reset to UNPAID
            if ($order->payment_status === \App\Enums\PaymentStatus::PAID && ($subtotal + $totalTax - $session->discount) > $order->total) {
                $updateData['payment_status'] = \App\Enums\PaymentStatus::UNPAID;
            }

            // If order was DELIVERED or CANCELED or REJECTED, reset to ACCEPT when adding new items
            if (in_array($order->status, [OrderStatus::DELIVERED, OrderStatus::CANCELED, OrderStatus::REJECTED])) {
                $updateData['status'] = OrderStatus::ACCEPT;
            }

            $order->update($updateData);
        }
    }
}
