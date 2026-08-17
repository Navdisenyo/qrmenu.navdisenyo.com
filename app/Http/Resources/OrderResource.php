<?php

namespace App\Http\Resources;


use App\Libraries\AppLibrary;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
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
            'user_id' => $this->user_id,
            'branch_id' => $this->branch_id,
            'branch_name' => optional($this->branch)->name,
            'table_name' => optional($this->diningTable)->name,
            'table_session_id' => $this->orderItems()->first()?->table_session_id ?? null,
            'table_session_status' => $this->orderItems()->first()?->tableSession?->status ?? null,
            'order_items' => optional($this->orderItems)->count(),
            "total_currency_price" => AppLibrary::currencyAmountFormat($this->total),
            "total_tax_currency_price" => AppLibrary::currencyAmountFormat($this->total_tax),
            "sgst" => $this->sgst,
            "sgst_currency_price" => AppLibrary::currencyAmountFormat($this->sgst),
            "cgst" => $this->cgst,
            "cgst_currency_price" => AppLibrary::currencyAmountFormat($this->cgst),
            "total_amount_price" => AppLibrary::flatAmountFormat($this->total),
            "discount" => $this->discount,
            "discount_type" => $this->discount_type,
            "discount_value" => $this->discount_value,
            "discount_currency_price" => AppLibrary::currencyAmountFormat($this->discount),
            "round_off" => $this->round_off,
            "round_off_currency_price" => AppLibrary::currencyAmountFormat($this->round_off),
            "delivery_charge_currency_price" => AppLibrary::currencyAmountFormat($this->delivery_charge),
            'payment_method' => $this->payment_method,
            'pos_payment_method' => $this->pos_payment_method,
            'pos_payment_note' => $this->pos_payment_note,
            'payment_status' => $this->payment_status,
            'preparation_time' => $this->preparation_time,
            'order_type' => $this->order_type,
            'order_datetime' => AppLibrary::datetime($this->order_datetime),
            'status' => $this->status,
            'is_advance_order' => $this->is_advance_order,
            'status_name' => trans('orderStatus.' . $this->status),
            'customer' => new OrderUserResource($this->user->load('roles', 'media')),
            'transaction' => new TransactionResource($this->transaction?->load('order')),
        ];
    }
}
