<?php

namespace App\Http\Resources;

use App\Libraries\AppLibrary;
use Illuminate\Http\Resources\Json\JsonResource;

class TableSessionDetailsResource extends JsonResource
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
            'session_code' => $this->session_code,
            'branch_id' => $this->branch_id,
            'branch' => new BranchResource($this->branch),
            'dining_table_id' => $this->dining_table_id,
            'dining_table' => new DiningTableResource($this->diningTable),
            'status' => $this->status,
            'subtotal_currency_price' => AppLibrary::currencyAmountFormat($this->subtotal),
            'total_tax_currency_price' => AppLibrary::currencyAmountFormat($this->total_tax),
            'discount_currency_price' => AppLibrary::currencyAmountFormat($this->discount),
            'total_currency_price' => AppLibrary::currencyAmountFormat($this->total),
            'total_amount_price' => AppLibrary::flatAmountFormat($this->total),
            'created_at' => AppLibrary::datetime($this->created_at),
            'paid_at' => $this->paid_at ? AppLibrary::datetime($this->paid_at) : null,
            'order_items' => OrderItemResource::collection($this->orderItems),
        ];
    }
}
