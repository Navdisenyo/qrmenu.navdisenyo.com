<?php

namespace App\Exports;

use App\Models\Order;
use App\Services\OnlineSaleReportService;
use App\Http\Requests\PaginateRequest;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use App\Libraries\AppLibrary;

class OnlineSaleReportExport implements FromCollection, WithHeadings, WithMapping
{
    public OnlineSaleReportService $onlineSaleReportService;
    public PaginateRequest $request;

    public function __construct(OnlineSaleReportService $onlineSaleReportService, PaginateRequest $request)
    {
        $this->onlineSaleReportService = $onlineSaleReportService;
        $this->request = $request;
    }

    /**
    * @return \Illuminate\Support\Collection
    */
    public function collection()
    {
        // Add paginate=0 to get all results instead of paginated ones
        $this->request->merge(['paginate' => 0]);
        return $this->onlineSaleReportService->list($this->request);
    }

    public function headings(): array
    {
        return [
            'Invoice No',
            'Invoice Date',
            'Online Partner',
            'Order No',
            'Bill Amount',
            'Branch'
        ];
    }

    public function map($order): array
    {
        return [
            $order->order_serial_no,
            AppLibrary::datetime($order->created_at),
            strtoupper($order->delivery_provider),
            $order->order_serial_no,
            AppLibrary::flatAmountFormat($order->total),
            optional($order->branch)->name,
        ];
    }
}
