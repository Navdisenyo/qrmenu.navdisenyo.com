<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InventoryWastageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'branch_id' => $this->branch_id,
            'branch_name' => optional($this->branch)->name,
            'inventory_id' => $this->inventory_id,
            'inventory_name' => optional($this->inventory)->name,
            'quantity' => (float) $this->quantity,
            'unit' => $this->unit,
            'reason' => $this->reason,
            'note' => $this->note,
            'cost_amount' => (float) $this->cost_amount,
            'created_by' => optional($this->createdBy)->name,
            'created_at' => $this->created_at->format('Y-m-d H:i:s'),
        ];
    }
}
