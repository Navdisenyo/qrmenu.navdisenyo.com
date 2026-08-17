<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InventoryTransactionResource extends JsonResource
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
            'inventory_id'   => $this->inventory_id,
            'branch_id'      => $this->branch_id,
            'user_id'        => $this->user_id,
            'user_name'      => optional($this->user)->name,
            'movement_type'  => $this->movement_type,
            'quantity'       => (float) $this->quantity,
            'previous_stock' => (float) $this->previous_stock,
            'current_stock'  => (float) $this->current_stock,
            'note'           => $this->note ?? '',
            'created_at'     => optional($this->created_at)->toDateTimeString(),
        ];
    }
}

