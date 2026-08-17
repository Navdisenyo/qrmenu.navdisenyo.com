<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ExpenseResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     */
    public function toArray(Request $request): array
    {
        return [
            'id'          => $this->id,
            'branch_id'   => $this->branch_id,
            'branch_name' => optional($this->branch)->name,
            'name'        => $this->name,
            'category'    => $this->category,
            'amount'      => (float) $this->amount,
            'date'        => $this->date ? $this->date->format('Y-m-d') : null,
            'notes'       => $this->notes ?? '',
            'created_at'  => $this->created_at ? $this->created_at->toIso8601String() : null,
        ];
    }
}
