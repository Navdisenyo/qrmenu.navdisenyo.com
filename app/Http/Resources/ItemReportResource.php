<?php

namespace App\Http\Resources;


use App\Libraries\AppLibrary;
use Illuminate\Http\Resources\Json\JsonResource;

class ItemReportResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param \Illuminate\Http\Request $request
     * @return array
     */
    public function toArray($request): array
    {
        $price = $this->price;
        return [
            "id"               => $this->id,
            "name"             => $this->name,
            "slug"             => $this->slug,
            "item_category_id" => $this->item_category_id,
            "tax_id"           => $this->tax_id,
            "flat_price"       => AppLibrary::flatAmountFormat($this->price),
            "convert_price"    => AppLibrary::convertAmountFormat($this->price),
            "currency_price"   => AppLibrary::currencyAmountFormat($this->price),
            "price"            => $this->price,
            "item_type"        => $this->item_type,
            "is_featured"      => $this->is_featured,
            "status"           => $this->status,
            "description"      => $this->description === null ? '' : $this->description,
            "caution"          => $this->caution === null ? '' : $this->caution,
            "order"            => $this->total_quantity ?? 0,
            "basic_price"      => AppLibrary::flatAmountFormat($this->total_price ?? 0),
            "gst_rate"         => optional($this->tax)->tax_rate ?? 0,
            "gst_amount"       => AppLibrary::flatAmountFormat($this->total_tax_amount ?? 0),
            "discount"         => AppLibrary::flatAmountFormat($this->total_discount ?? 0),
            "total"            => AppLibrary::flatAmountFormat(($this->total_price ?? 0) + ($this->total_tax_amount ?? 0) - ($this->total_discount ?? 0)),
            "thumb"            => $this->thumb,
            "cover"            => $this->cover,
            "preview"          => $this->preview,
            "category_name"    => optional($this->category)->name,
            "category"         => new ItemCategoryResource($this->category)
        ];
    }
}
