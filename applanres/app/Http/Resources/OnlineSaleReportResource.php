<?php

namespace App\Http\Resources;

use App\Libraries\AppLibrary;
use Illuminate\Http\Resources\Json\JsonResource;

class OnlineSaleReportResource extends JsonResource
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
            'invoice_date' => AppLibrary::datetime($this->created_at),
            'online_partner' => strtoupper($this->delivery_provider),
            'order_no' => $this->order_serial_no,
            'bill_amount' => AppLibrary::currencyAmountFormat($this->total),
            'bill_amount_flat' => AppLibrary::flatAmountFormat($this->total),
            'branch_name' => optional($this->branch)->name,
            'order_items' => $this->orderItems->map(function ($item) {
                return [
                    'id' => $item->id,
                    'item_name' => optional($item->item)->name ?? 'Unknown Item',
                    'rate' => AppLibrary::currencyAmountFormat($item->price),
                    'qty' => $item->quantity,
                    'uom' => 'Nos', // Defaulting to Nos or fetching from item if available
                    'discount' => AppLibrary::currencyAmountFormat($item->discount),
                    'gst' => AppLibrary::currencyAmountFormat($item->tax_amount),
                    'basic' => AppLibrary::currencyAmountFormat($item->total_price - $item->tax_amount),
                    'amount' => AppLibrary::currencyAmountFormat($item->total_price),
                ];
            }),
        ];
    }
}
