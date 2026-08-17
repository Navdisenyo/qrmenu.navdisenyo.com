<?php

namespace App\Http\Resources;

use App\Enums\Ask;
use App\Libraries\AppLibrary;
use Illuminate\Http\Resources\Json\JsonResource;

class KDSOrderDetailsResource extends JsonResource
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
            'id'                                  => $this->id,
            'order_serial_no'                     => $this->order_serial_no,
            'token'                               => $this->token,
            'order_type'                          => $this->order_type,
            'order_datetime'                      => AppLibrary::datetime($this->order_datetime),
            'order_date'                          => AppLibrary::date($this->order_datetime),
            'order_time'                          => AppLibrary::time($this->order_datetime),
            'delivery_date'                       => $this->is_advance_order == Ask::YES ? AppLibrary::increaseDate($this->order_datetime, 1) : AppLibrary::date($this->order_datetime),
            'delivery_time'                       => $this->is_advance_order == Ask::YES ? AppLibrary::deliveryTime($this->delivery_time) : AppLibrary::deliveryTimeCheck($this->delivery_time),
            'is_advance_order'                    => $this->is_advance_order,
            'preparation_time'                    => $this->preparation_time,
            'status'                              => $this->status,
            'status_name'                         => trans('orderStatus.' . $this->status),
            'order_items'                         => OrderItemResource::collection($this->orderItems->load('orderItem')),
            'grouped_order_items'                 => $this->buildGroupedOrderItems(),
            'table_name'                          => $this->diningTable?->name,
        ];
    }

    /**
     * Group order items by their creation minute (KOT batch) for KDS display.
     * Each group represents a distinct order round placed at a different time.
     */
    private function buildGroupedOrderItems(): array
    {
        $items = $this->orderItems->loadMissing('orderItem');

        // Fallback timestamp for legacy items with no created_at
        $fallbackTimestamp = $this->order_datetime;

        $groups = [];
        foreach ($items as $item) {
            if ($item->created_at) {
                $timestamp = $item->created_at;
                $key       = $item->created_at->format('Y-m-d H:i');
            } else {
                $timestamp = $fallbackTimestamp;
                $key       = $fallbackTimestamp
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

        ksort($groups);

        return array_values($groups);
    }
}