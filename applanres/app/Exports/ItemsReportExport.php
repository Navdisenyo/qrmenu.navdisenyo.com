<?php

namespace App\Exports;

use App\Libraries\AppLibrary;
use App\Services\ItemService;
use App\Http\Requests\PaginateRequest;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\FromCollection;

class ItemsReportExport implements FromCollection, WithHeadings
{

    public ItemService $itemService;
    public PaginateRequest $request;

    public function __construct(ItemService $itemService, $request)
    {
        $this->itemService = $itemService;
        $this->request     = $request;
    }

    public function collection() : \Illuminate\Support\Collection
    {
        $itemsReportArray  = [];
        $itemsReportsArray = $this->itemService->itemReport($this->request);

        $totalQty = 0;
        $totalBasic = 0;
        $totalGstAmount = 0;
        $totalDiscount = 0;
        $totalAmount = 0;
        
        foreach ($itemsReportsArray as $item) {
            $totalQty += $item->total_quantity ?? 0;
            $basic = $item->total_price ?? 0;
            $gstAmount = $item->total_tax_amount ?? 0;
            $discount = $item->total_discount ?? 0;
            $amount = $basic + $gstAmount - $discount;

            $totalBasic += $basic;
            $totalGstAmount += $gstAmount;
            $totalDiscount += $discount;
            $totalAmount += $amount;

            $itemsReportArray[] = [
                $item->name,
                optional($item->category)->name,
                $item->total_quantity ?? 0,
                AppLibrary::flatAmountFormat($basic),
                optional($item->tax)->tax_rate ?? 0,
                AppLibrary::flatAmountFormat($gstAmount),
                AppLibrary::flatAmountFormat($discount),
                AppLibrary::flatAmountFormat($amount)
            ];
        }
        $itemsReportArray[] = [
            trans('all.label.total'),
            '',
            $totalQty,
            AppLibrary::flatAmountFormat($totalBasic),
            '',
            AppLibrary::flatAmountFormat($totalGstAmount),
            AppLibrary::flatAmountFormat($totalDiscount),
            AppLibrary::flatAmountFormat($totalAmount)
        ];
        return collect($itemsReportArray);
    }

    public function headings() : array
    {
        return [
            trans('all.label.name'),
            trans('all.label.item_category_id'),
            trans('all.label.quantity'),
            'Basic',
            'GST%',
            'GST Amount',
            'Discount',
            trans('all.label.total'),
        ];
    }
}
