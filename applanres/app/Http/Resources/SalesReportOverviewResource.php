<?php

namespace App\Http\Resources;


use App\Libraries\AppLibrary;
use Illuminate\Http\Resources\Json\JsonResource;

class SalesReportOverviewResource extends JsonResource
{
    public $info;

    public function __construct($info)
    {
        parent::__construct($info);
        $this->info = $info;
    }

    public function toArray($request)
    {
        return [
            "total_orders"           => $this->info['total_orders'],
            "total_earnings"         => $this->info['total_earnings'],
            "total_discounts"        => $this->info['total_discounts'],
            "total_taxes"            => $this->info['total_taxes'],
            "total_sgst"             => $this->info['total_sgst'],
            "total_cgst"             => $this->info['total_cgst'],
            "total_delivery_charges" => $this->info['total_delivery_charges'],
            "total_extra_charges"    => $this->info['total_extra_charges'] ?? AppLibrary::currencyAmountFormat(0),
            "payment_summary"        => $this->info['payment_summary'] ?? [],
            "global_totals"          => $this->info['global_totals'] ?? null,
        ];
    }
}
