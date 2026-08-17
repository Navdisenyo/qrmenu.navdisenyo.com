<?php

namespace App\Http\Resources;


use Illuminate\Http\Resources\Json\JsonResource;

class BranchResource extends JsonResource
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
            "id" => $this->id,
            "name" => $this->name,
            "email" => $this->email === null ? '' : $this->email,
            "phone" => $this->phone === null ? '' : $this->phone,
            "latitude" => $this->latitude === null ? '' : $this->latitude,
            "longitude" => $this->longitude === null ? '' : $this->longitude,
            "city" => $this->city,
            "state" => $this->state,
            "zip_code" => $this->zip_code,
            "address" => $this->address,
            "status" => $this->status,
            "is_payment_enabled" => $this->is_payment_enabled,
            "is_auto_print_enabled" => $this->is_auto_print_enabled,
            "logo" => $this->logo,
            "google_review_url" => $this->google_review_url,

        ];
    }
}
