<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InventoryResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'             => $this->id,
            'branch_id'      => $this->branch_id,
            'branch_name'    => optional($this->branch)->name,
            'name'           => $this->name,
            'sku'            => $this->sku ?? '',
            'unit'           => $this->unit ?? '',
            'stock_quantity' => (float) $this->stock_quantity,
            'alert_quantity' => (float) $this->alert_quantity,
            'cost_price'        => (float) $this->cost_price,
            'purchase_price'    => (float) $this->purchase_price,
            'purchase_quantity' => (float) $this->purchase_quantity,
            'supplier'          => $this->supplier ?? '',
            'is_low_stock'      => (float) $this->stock_quantity <= (float) $this->alert_quantity,
            'status'            => $this->status,
            'transactions'      => InventoryTransactionResource::collection($this->whenLoaded('transactions')),
        ];
    }
}

