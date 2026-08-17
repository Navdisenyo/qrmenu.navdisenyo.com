<?php

namespace App\Http\Resources;


use App\Libraries\AppLibrary;
use Illuminate\Http\Resources\Json\JsonResource;

class SimpleOrderResource extends JsonResource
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
            'id'                           => $this->id,
            'order_serial_no'              => $this->order_serial_no,
            'order_datetime'               => AppLibrary::datetime($this->order_datetime),
            "total_currency_price"         => AppLibrary::currencyAmountFormat($this->total),
            "total_amount_price"           => AppLibrary::flatAmountFormat($this->total),
            "subtotal_amount_price"        => AppLibrary::flatAmountFormat($this->subtotal),
            "discount_amount_price"        => AppLibrary::flatAmountFormat($this->discount),
            "discount_currency_price"      => AppLibrary::currencyAmountFormat($this->discount),
            "sgst_currency_price"          => AppLibrary::currencyAmountFormat($this->sgst),
            "cgst_currency_price"          => AppLibrary::currencyAmountFormat($this->cgst),
            "delivery_charge_amount_price" => AppLibrary::flatAmountFormat($this->delivery_charge),
            "extra_charge_amount_price"    => AppLibrary::flatAmountFormat($this->extra_charge),
            "extra_charge_currency_price"  => AppLibrary::currencyAmountFormat($this->extra_charge),
            "round_off_amount_price"       => AppLibrary::flatAmountFormat($this->round_off),
            "round_off_currency_price"     => AppLibrary::currencyAmountFormat($this->round_off),
            'payment_method'               => $this->payment_method,
            'payment_status'               => $this->payment_status,
            'transaction'                  => $this->transaction ? strtoupper($this->transaction?->payment_method) : null,
            'order_type'                   => $this->order_type,
            'source'                       => $this->source,
            'pos_payment_method'           => $this->pos_payment_method,
            'status'                       => $this->status,
            'status_name'                  => trans('orderStatus.' . $this->status),
            'customer_name'                => $this->user?->name,
            'payments'                     => $this->payments,
        ];
    }
}