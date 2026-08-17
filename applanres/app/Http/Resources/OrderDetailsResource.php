<?php

namespace App\Http\Resources;

use App\Enums\Ask;
use App\Libraries\AppLibrary;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderDetailsResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param \Illuminate\Http\Request $request
     * @return array
     */
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'order_serial_no' => $this->order_serial_no,
            'token' => $this->token,
            "subtotal" => $this->subtotal,
            "subtotal_currency_price" => AppLibrary::currencyAmountFormat($this->subtotal),
            "subtotal_without_tax_currency_price" => AppLibrary::currencyAmountFormat($this->subtotal),
            "discount" => $this->discount,
            "discount_type" => $this->discount_type,
            "discount_value" => $this->discount_value,
            "discount_currency_price" => AppLibrary::currencyAmountFormat($this->discount),
            "round_off" => $this->round_off,
            "round_off_currency_price" => AppLibrary::currencyAmountFormat($this->round_off),
            "delivery_charge" => $this->delivery_charge,
            "delivery_charge_currency_price" => AppLibrary::currencyAmountFormat($this->delivery_charge),
            "extra_charge" => $this->extra_charge,
            "extra_charge_currency_price" => AppLibrary::currencyAmountFormat($this->extra_charge),
            "total" => $this->total,
            "total_currency_price" => AppLibrary::currencyAmountFormat($this->total),
            "total_tax" => $this->total_tax,
            "total_tax_currency_price" => AppLibrary::currencyAmountFormat($this->total_tax),
            "sgst" => $this->sgst,
            "sgst_currency_price" => AppLibrary::currencyAmountFormat($this->sgst),
            "cgst" => $this->cgst,
            "cgst_currency_price" => AppLibrary::currencyAmountFormat($this->cgst),
            'order_type' => $this->order_type,
            'order_datetime' => AppLibrary::datetime($this->order_datetime),
            'order_date' => AppLibrary::date($this->order_datetime),
            'order_time' => AppLibrary::time($this->order_datetime),
            'delivery_date' => $this->is_advance_order == Ask::YES ? AppLibrary::increaseDate($this->order_datetime, 1) : AppLibrary::date($this->order_datetime),
            'delivery_time' => str_contains($this->delivery_time, '-') ? AppLibrary::deliveryTime($this->delivery_time) : $this->delivery_time,
            'payment_method' => $this->payment_method,
            'payment_status' => $this->payment_status,
            'is_advance_order' => $this->is_advance_order,
            'preparation_time' => $this->preparation_time,
            'status' => $this->status,
            'status_name' => trans('orderStatus.' . $this->status),
            'source' => $this->source,
            'reason' => $this->reason,
            'customer_name' => $this->customer_name,
            'delivery_location' => $this->delivery_location,
            'user' => new OrderUserResource($this->user?->load('roles', 'media')),
            'order_address' => new AddressResource($this->address),
            'branch' => new BranchResource($this->branch?->loadMissing('media')),
            'branch_review_url' => $this->status === \App\Enums\OrderStatus::DELIVERED && $this->branch?->google_review_url && !preg_match('/\.(jpg|jpeg|png|gif|webp|svg)/i', $this->branch->google_review_url) ? $this->branch->google_review_url : null,
            'transaction' => new TransactionResource($this->transaction),
            'order_items' => OrderItemResource::collection($this->orderItems->load('orderItem')),
            'grouped_order_items' => $this->buildGroupedOrderItems(),
            'table_name' => $this->diningTable?->name,
            'table_slug' => $this->diningTable?->slug,
            'pos_payment_method' => $this->pos_payment_method,
            'pos_payment_note' => $this->pos_payment_note,
            'pos_received_currency_amount' => AppLibrary::currencyAmountFormat($this->pos_received_amount),
            'cash_back_amount' => $this->pos_received_amount - $this->total,
            'cash_back_currency_amount' => AppLibrary::currencyAmountFormat($this->pos_received_amount - $this->total),
            'table_session_id' => $this->orderItems->first()?->table_session_id ?? null,
            'table_session_status' => $this->orderItems->first()?->tableSession?->status ?? null,
            'kot_token_no' => ($this->order_type == \App\Enums\OrderType::DELIVERY || $this->order_type == \App\Enums\OrderType::TAKEAWAY) ? \App\Models\Order::withTrashed()
                ->whereDate('order_datetime', \Carbon\Carbon::parse($this->order_datetime)->toDateString())
                ->whereIn('order_type', [\App\Enums\OrderType::DELIVERY, \App\Enums\OrderType::TAKEAWAY])
                ->where('id', '<=', $this->id)
                ->count() : null,
        ];
    }

    /**
     * Group order items by their creation minute (KOT batch).
     * Each group represents a distinct order batch placed at the same time.
     *
     * @return array
     */
    private function buildGroupedOrderItems(): array
    {
        // Ensure orderItem relation is loaded to avoid N+1
        $items = $this->orderItems->loadMissing('orderItem');

        // Fallback timestamp: use order_datetime if items have no created_at (legacy data)
        $fallbackTimestamp = $this->order_datetime;

        // Group by Y-m-d H:i (minute precision) — natural KOT batch boundary
        $groups = [];
        foreach ($items as $item) {
            if ($item->created_at) {
                $timestamp  = $item->created_at;
                $key        = $item->created_at->format('Y-m-d H:i');
            } else {
                // Legacy item: no created_at stored — use order's own datetime as fallback
                $timestamp  = $fallbackTimestamp;
                $key        = $fallbackTimestamp
                    ? \Carbon\Carbon::parse($fallbackTimestamp)->format('Y-m-d H:i')
                    : 'unknown';
            }

            if (!isset($groups[$key])) {
                $groups[$key] = [
                    'batch_key'      => $key,
                    'batch_time'     => $timestamp ? AppLibrary::time($timestamp) : null,
                    'batch_datetime' => $timestamp ? AppLibrary::datetime($timestamp) : null,
                    'items'          => [],
                ];
            }

            $groups[$key]['items'][] = (new OrderItemResource($item))->toArray(request());
        }

        // Sort groups chronologically and re-index
        ksort($groups);

        return array_values($groups);
    }
}