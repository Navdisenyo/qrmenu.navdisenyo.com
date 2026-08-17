<?php

namespace App\Exports;

use App\Services\ExecutiveSalesSummaryService;
use App\Http\Requests\PaginateRequest;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithTitle;

class ExecutiveSalesSummaryExport implements FromArray, WithTitle
{
    protected ExecutiveSalesSummaryService $service;
    protected PaginateRequest $request;

    public function __construct(ExecutiveSalesSummaryService $service, PaginateRequest $request)
    {
        $this->service = $service;
        $this->request = $request;
    }

    public function array(): array
    {
        $data = $this->service->getSummary($this->request);

        $from = $this->request->get('from_date') ? date('d M Y', strtotime($this->request->get('from_date'))) : 'N/A';
        $to = $this->request->get('to_date') ? date('d M Y', strtotime($this->request->get('to_date'))) : 'N/A';

        $rows = [];

        // Header Section
        $rows[] = ['EXECUTIVE SALES SUMMARY REPORT'];
        $rows[] = ['Period:', $from . ' to ' . $to];
        $rows[] = [];

        // 1. KPI Cards
        $rows[] = ['KEY PERFORMANCE INDICATORS (KPI)'];
        $rows[] = ['Metric', 'Value'];
        $rows[] = ['Total Orders', $data['kpis']['total_orders']];
        $rows[] = ['Total Sales', number_format($data['kpis']['total_sales'], 2)];
        $rows[] = ['Average Bill Value', number_format($data['kpis']['average_bill_value'], 2)];
        $rows[] = ['Total GST', number_format($data['kpis']['total_gst'], 2)];
        $rows[] = ['Total Discounts', number_format($data['kpis']['total_discounts'], 2)];
        $rows[] = [];

        // 2. Billing Summary
        $rows[] = ['BILLING SUMMARY BREAKDOWN'];
        $rows[] = ['Metric', 'Amount'];
        $rows[] = ['Invoice Range', $data['billing_summary']['invoice_range']];
        $rows[] = ['Subtotal', number_format($data['billing_summary']['subtotal'], 2)];
        $rows[] = ['Discount', number_format($data['billing_summary']['discount'], 2)];
        $rows[] = ['Delivery Charge', number_format($data['billing_summary']['delivery_charge'], 2)];
        $rows[] = ['Extra Charge', number_format($data['billing_summary']['extra_charge'], 2)];
        $rows[] = ['CGST', number_format($data['billing_summary']['cgst'], 2)];
        $rows[] = ['SGST', number_format($data['billing_summary']['sgst'], 2)];
        $rows[] = ['Round Off', number_format($data['billing_summary']['round_off'], 2)];
        $rows[] = ['Grand Total', number_format($data['billing_summary']['grand_total'], 2)];
        $rows[] = [];

        // 3. Order Type Summary
        $rows[] = ['ORDER TYPE DISTRIBUTION'];
        $rows[] = ['Order Type', 'Orders Count', 'Sales Amount'];
        $rows[] = ['Dine-In', $data['order_type_summary']['dine_in']['count'], number_format($data['order_type_summary']['dine_in']['amount'], 2)];
        $rows[] = ['Takeaway', $data['order_type_summary']['takeaway']['count'], number_format($data['order_type_summary']['takeaway']['amount'], 2)];
        $rows[] = ['Delivery (Standard)', $data['order_type_summary']['delivery_standard']['count'], number_format($data['order_type_summary']['delivery_standard']['amount'], 2)];
        $rows[] = ['Zomato', $data['order_type_summary']['zomato']['count'], number_format($data['order_type_summary']['zomato']['amount'], 2)];
        $rows[] = ['Swiggy', $data['order_type_summary']['swiggy']['count'], number_format($data['order_type_summary']['swiggy']['amount'], 2)];
        $rows[] = [];

        // 4. Payment Modes Summary
        $rows[] = ['PAYMENT MODES SUMMARY'];
        $rows[] = ['Payment Mode', 'Transaction Count', 'Collected Amount'];
        $rows[] = ['Cash', $data['payment_summary']['cash']['count'], number_format($data['payment_summary']['cash']['amount'], 2)];
        $rows[] = ['UPI / Mobile Banking', $data['payment_summary']['upi']['count'], number_format($data['payment_summary']['upi']['amount'], 2)];
        $rows[] = ['Card', $data['payment_summary']['card']['count'], number_format($data['payment_summary']['card']['amount'], 2)];
        $rows[] = ['Wallet / Other', $data['payment_summary']['wallet']['count'], number_format($data['payment_summary']['wallet']['amount'], 2)];
        $rows[] = ['Split Payment', $data['payment_summary']['split']['count'], number_format($data['payment_summary']['split']['amount'], 2)];
        $rows[] = [];

        // 5. GST Slab Breakdown
        $rows[] = ['TAX / GST SLAB BREAKDOWN'];
        $rows[] = ['Slab Name', 'CGST Rate', 'SGST Rate', 'CGST Amount', 'SGST Amount', 'Total Tax'];
        foreach ($data['gst_summary'] as $slab) {
            $rows[] = [
                $slab['slab'],
                $slab['cgst_rate'],
                $slab['sgst_rate'],
                number_format($slab['cgst_amount'], 2),
                number_format($slab['sgst_amount'], 2),
                number_format($slab['total_amount'], 2)
            ];
        }
        $rows[] = [];

        // 6. Online Channel Summary
        $rows[] = ['ONLINE DELIVERY CHANNELS PERFORMANCE'];
        $rows[] = ['Metric', 'Zomato', 'Swiggy', 'Total'];
        $rows[] = ['Order Count', $data['online_delivery_summary']['zomato_count'], $data['online_delivery_summary']['swiggy_count'], $data['online_delivery_summary']['zomato_count'] + $data['online_delivery_summary']['swiggy_count']];
        $rows[] = ['Sales Amount', number_format($data['online_delivery_summary']['zomato_sales'], 2), number_format($data['online_delivery_summary']['swiggy_sales'], 2), number_format($data['online_delivery_summary']['total_sales'], 2)];
        $rows[] = ['GST Collected', number_format($data['online_delivery_summary']['zomato_gst'], 2), number_format($data['online_delivery_summary']['swiggy_gst'], 2), number_format($data['online_delivery_summary']['total_gst'], 2)];
        $rows[] = ['Simulated Commission (20%)', '', '', number_format($data['online_delivery_summary']['commission'], 2)];
        $rows[] = [];

        // 7. Top Selling Items
        $rows[] = ['TOP 10 SELLING ITEMS BY REVENUE'];
        $rows[] = ['Rank', 'Item Name', 'Quantity Sold', 'Revenue Generated'];
        $rank = 1;
        foreach ($data['top_selling_items'] as $item) {
            $rows[] = [
                $rank++,
                $item['item_name'],
                $item['qty_sold'],
                number_format($item['revenue'], 2)
            ];
        }

        return $rows;
    }

    public function title(): string
    {
        return 'Executive Sales Summary';
    }
}
