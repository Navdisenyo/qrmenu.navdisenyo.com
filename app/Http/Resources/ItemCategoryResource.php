<?php

namespace App\Http\Resources;


use Illuminate\Http\Resources\Json\JsonResource;

class ItemCategoryResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param \Illuminate\Http\Request $request
     * @return array
     */
    public function toArray($request) : array
    {
        return [
            'id'          => $this->id,
            'branch_id'   => $this->branch_id,
            'branch_name' => optional($this->branch)->name,
            'name'        => $this->name,
            'slug'        => $this->slug,
            'description' => $this->description === null ? '' : $this->description,
            'status'      => $this->status,
            'thumb'       => $this->thumb,
            'cover'       => $this->cover
        ];
    }
}
