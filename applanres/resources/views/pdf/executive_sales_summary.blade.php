<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Executive Sales Summary</title>
    <style>
        * { box-sizing: border-box; }

        body {
            font-family: "DejaVu Sans", "Helvetica Neue", Helvetica, Arial, sans-serif;
            color: #1F1F39;
            margin: 0;
            padding: 20px 24px;
            font-size: 11px;
            background: #fff;
        }

        /* ── HEADER ──────────────────────────────────────── */
        .header {
            text-align: center;
            margin-bottom: 18px;
            border-bottom: 2px solid #ff006b;
            padding-bottom: 12px;
        }
        .header h1 {
            font-size: 18px;
            margin: 0 0 4px 0;
            font-weight: 700;
            color: #1F1F39;
        }
        .header .subtitle {
            margin: 2px 0;
            color: #6E7191;
            font-size: 10px;
        }
        .report-title {
            color: #ff006b;
            font-size: 14px;
            font-weight: 700;
            margin: 10px 0 4px 0;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .header-meta {
            font-size: 10px;
            color: #4E5171;
            margin: 3px 0;
        }
        .header-meta strong {
            color: #1F1F39;
        }

        /* ── SECTION TITLE ───────────────────────────────── */
        .section-title {
            font-size: 11px;
            font-weight: 700;
            margin: 14px 0 6px 0;
            color: #fff;
            background: #1F1F39;
            padding: 5px 8px;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }

        /* ── KPI ROW ─────────────────────────────────────── */
        .kpi-outer {
            width: 100%;
            margin-bottom: 10px;
        }
        .kpi-outer table {
            width: 100%;
            border-collapse: collapse;
            border: none;
            outline: none;
            margin: 0;
        }
        .kpi-cell {
            width: 20%;
            text-align: center;
            background: #F8FBFB;
            border: 1px solid #E2E8F0;
            padding: 8px 4px;
        }
        .kpi-gap {
            width: 1.25%;
            border: none;
            background: transparent;
        }
        .kpi-label {
            font-size: 9px;
            font-weight: 700;
            color: #6E7191;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }
        .kpi-val {
            font-size: 13px;
            font-weight: 700;
            color: #ff006b;
            margin-top: 3px;
        }

        /* ── TWO-COLUMN LAYOUT (DomPDF safe: nested tables) ─ */
        .two-col-wrap {
            width: 100%;
            margin-bottom: 6px;
        }
        .two-col-wrap > table {
            width: 100%;
            border-collapse: collapse;
            border: none;
            outline: none;
            margin: 0;
        }
        .col-left {
            width: 50%;
            vertical-align: top;
            padding-right: 8px;
        }
        .col-right {
            width: 50%;
            vertical-align: top;
            padding-left: 8px;
        }

        /* ── DATA TABLES ─────────────────────────────────── */
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 0;
            font-size: 10px;
        }
        .data-table th {
            background: #F1F5F9;
            color: #374151;
            font-size: 9px;
            font-weight: 700;
            text-transform: uppercase;
            padding: 6px 8px;
            border: 1px solid #E2E8F0;
            text-align: left;
        }
        .data-table td {
            color: #4E5171;
            padding: 6px 8px;
            border: 1px solid #E2E8F0;
            text-align: left;
        }
        .data-table .text-right { text-align: right; }
        .data-table .text-center { text-align: center; }
        .data-table .bold { font-weight: 700; color: #1F1F39; }
        .data-table .total-row {
            background: #F8FBFB;
            font-weight: 700;
        }
        .data-table .total-row td {
            color: #1F1F39;
        }
        .data-table .primary-val { color: #ff006b; font-weight: 700; }
        .data-table .red-val { color: #dc2626; }
        .data-table .empty-row td {
            text-align: center;
            color: #9CA3AF;
            font-style: italic;
        }

        /* ── BILLING SUMMARY (key-value) ─────────────────── */
        .billing-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 10px;
        }
        .billing-table td {
            padding: 6px 8px;
            border: 1px solid #E2E8F0;
        }
        .billing-table .label-col {
            width: 55%;
            color: #6E7191;
        }
        .billing-table .value-col {
            width: 45%;
            text-align: right;
            color: #1F1F39;
            font-weight: 600;
        }
        .billing-table .grand-row td {
            background: #1F1F39;
            color: #fff !important;
            font-weight: 700;
            font-size: 11px;
        }
        .billing-table .grand-row .value-col {
            color: #ff006b !important;
        }

        /* ── FOOTER ──────────────────────────────────────── */
        .footer {
            margin-top: 24px;
            text-align: center;
            font-size: 9px;
            color: #9CA3AF;
            border-top: 1px solid #E2E8F0;
            padding-top: 8px;
        }
    </style>
</head>
<body>

    {{-- ═══════════════════════════════════════════════════ --}}
    {{-- HEADER                                              --}}
    {{-- ═══════════════════════════════════════════════════ --}}
    <div class="header">
        <h1>{{ $company['company_name'] ?? 'Restaurant' }}</h1>
        @if(!empty($company['company_address']))
            <div class="subtitle">{{ $company['company_address'] }}</div>
        @endif
        @if(!empty($company['company_email']) || !empty($company['company_phone']))
            <div class="subtitle">
                @if(!empty($company['company_email']))Email: {{ $company['company_email'] }}@endif
                @if(!empty($company['company_email']) && !empty($company['company_phone'])) &nbsp;|&nbsp; @endif
                @if(!empty($company['company_phone']))Phone: {{ $company['company_phone'] }}@endif
            </div>
        @endif
        <div class="report-title">Executive Sales Summary</div>
        <div class="header-meta">
            <strong>Branch:</strong> {{ $branch_name ?? 'All Branches' }}
            &nbsp;&nbsp;|&nbsp;&nbsp;
            <strong>Period:</strong> {{ $from_date }} to {{ $to_date }}
            &nbsp;&nbsp;|&nbsp;&nbsp;
            <strong>Generated:</strong> {{ now()->format('d M Y, h:i A') }}
        </div>
    </div>

    {{-- ═══════════════════════════════════════════════════ --}}
    {{-- KEY PERFORMANCE INDICATORS                          --}}
    {{-- ═══════════════════════════════════════════════════ --}}
    <div class="section-title">Key Performance Indicators</div>
    <div class="kpi-outer">
        <table>
            <tr>
                <td class="kpi-cell">
                    <div class="kpi-label">Total Orders</div>
                    <div class="kpi-val">{{ $kpis['total_orders'] }}</div>
                </td>
                <td class="kpi-gap"></td>
                <td class="kpi-cell">
                    <div class="kpi-label">Total Sales</div>
                    <div class="kpi-val">{{ App\Libraries\AppLibrary::currencyAmountFormat($kpis['total_sales']) }}</div>
                </td>
                <td class="kpi-gap"></td>
                <td class="kpi-cell">
                    <div class="kpi-label">Avg. Bill Value</div>
                    <div class="kpi-val">{{ App\Libraries\AppLibrary::currencyAmountFormat($kpis['average_bill_value']) }}</div>
                </td>
                <td class="kpi-gap"></td>
                <td class="kpi-cell">
                    <div class="kpi-label">Total GST</div>
                    <div class="kpi-val">{{ App\Libraries\AppLibrary::currencyAmountFormat($kpis['total_gst']) }}</div>
                </td>
                <td class="kpi-gap"></td>
                <td class="kpi-cell">
                    <div class="kpi-label">Discounts</div>
                    <div class="kpi-val">{{ App\Libraries\AppLibrary::currencyAmountFormat($kpis['total_discounts']) }}</div>
                </td>
            </tr>
        </table>
    </div>

    {{-- ═══════════════════════════════════════════════════ --}}
    {{-- ROW 1 : BILLING SUMMARY | ORDER TYPE BREAKDOWN      --}}
    {{-- ═══════════════════════════════════════════════════ --}}
    <div class="two-col-wrap">
        <table>
            <tr>
                {{-- LEFT: Billing Summary --}}
                <td class="col-left">
                    <div class="section-title">Executive Billing Summary</div>
                    <table class="billing-table">
                        <tr>
                            <td class="label-col">Order Count</td>
                            <td class="value-col">{{ $billing_summary['order_count'] }}</td>
                        </tr>
                        <tr>
                            <td class="label-col">Invoice Number Range</td>
                            <td class="value-col">{{ $billing_summary['invoice_range'] }}</td>
                        </tr>
                        <tr>
                            <td class="label-col">Sub Total</td>
                            <td class="value-col">{{ App\Libraries\AppLibrary::currencyAmountFormat($billing_summary['subtotal']) }}</td>
                        </tr>
                        <tr>
                            <td class="label-col">Discount</td>
                            <td class="value-col" style="color: #dc2626;">-{{ App\Libraries\AppLibrary::currencyAmountFormat($billing_summary['discount']) }}</td>
                        </tr>
                        <tr>
                            <td class="label-col">Delivery Charge</td>
                            <td class="value-col">{{ App\Libraries\AppLibrary::currencyAmountFormat($billing_summary['delivery_charge']) }}</td>
                        </tr>
                        <tr>
                            <td class="label-col">Extra Charge</td>
                            <td class="value-col">{{ App\Libraries\AppLibrary::currencyAmountFormat($billing_summary['extra_charge']) }}</td>
                        </tr>
                        <tr>
                            <td class="label-col">CGST</td>
                            <td class="value-col">{{ App\Libraries\AppLibrary::currencyAmountFormat($billing_summary['cgst']) }}</td>
                        </tr>
                        <tr>
                            <td class="label-col">SGST</td>
                            <td class="value-col">{{ App\Libraries\AppLibrary::currencyAmountFormat($billing_summary['sgst']) }}</td>
                        </tr>
                        <tr>
                            <td class="label-col">Round Off</td>
                            <td class="value-col">{{ App\Libraries\AppLibrary::currencyAmountFormat($billing_summary['round_off']) }}</td>
                        </tr>
                        <tr class="grand-row">
                            <td class="label-col">Grand Total</td>
                            <td class="value-col">{{ App\Libraries\AppLibrary::currencyAmountFormat($billing_summary['grand_total']) }}</td>
                        </tr>
                    </table>
                </td>

                {{-- RIGHT: Order Type Breakdown --}}
                <td class="col-right">
                    <div class="section-title">Order Type Summary</div>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Order Type</th>
                                <th class="text-center">Orders</th>
                                <th class="text-right">Sales</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="bold">Dine-In</td>
                                <td class="text-center">{{ $order_type_summary['dine_in']['count'] }}</td>
                                <td class="text-right">{{ App\Libraries\AppLibrary::currencyAmountFormat($order_type_summary['dine_in']['amount']) }}</td>
                            </tr>
                            <tr>
                                <td class="bold">Takeaway</td>
                                <td class="text-center">{{ $order_type_summary['takeaway']['count'] }}</td>
                                <td class="text-right">{{ App\Libraries\AppLibrary::currencyAmountFormat($order_type_summary['takeaway']['amount']) }}</td>
                            </tr>
                            <tr>
                                <td class="bold">Delivery</td>
                                <td class="text-center">{{ $order_type_summary['delivery_standard']['count'] }}</td>
                                <td class="text-right">{{ App\Libraries\AppLibrary::currencyAmountFormat($order_type_summary['delivery_standard']['amount']) }}</td>
                            </tr>
                            <tr>
                                <td class="bold">Zomato</td>
                                <td class="text-center">{{ $order_type_summary['zomato']['count'] }}</td>
                                <td class="text-right">{{ App\Libraries\AppLibrary::currencyAmountFormat($order_type_summary['zomato']['amount']) }}</td>
                            </tr>
                            <tr>
                                <td class="bold">Swiggy</td>
                                <td class="text-center">{{ $order_type_summary['swiggy']['count'] }}</td>
                                <td class="text-right">{{ App\Libraries\AppLibrary::currencyAmountFormat($order_type_summary['swiggy']['amount']) }}</td>
                            </tr>
                            <tr>
                                <td class="bold">Magicpin</td>
                                <td class="text-center">{{ $order_type_summary['magicpin']['count'] }}</td>
                                <td class="text-right">{{ App\Libraries\AppLibrary::currencyAmountFormat($order_type_summary['magicpin']['amount']) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </td>
            </tr>
        </table>
    </div>

    {{-- ═══════════════════════════════════════════════════ --}}
    {{-- ROW 2 : PAYMENT SUMMARY | GST SLAB BREAKDOWN        --}}
    {{-- ═══════════════════════════════════════════════════ --}}
    <div class="two-col-wrap">
        <table>
            <tr>
                {{-- LEFT: Payment Summary --}}
                <td class="col-left">
                    <div class="section-title">Payment Summary</div>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Payment Mode</th>
                                <th class="text-center">Count</th>
                                <th class="text-right">Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="bold">Cash</td>
                                <td class="text-center">{{ $payment_summary['cash']['count'] }}</td>
                                <td class="text-right">{{ App\Libraries\AppLibrary::currencyAmountFormat($payment_summary['cash']['amount']) }}</td>
                            </tr>
                            <tr>
                                <td class="bold">UPI / Mobile Banking</td>
                                <td class="text-center">{{ $payment_summary['upi']['count'] }}</td>
                                <td class="text-right">{{ App\Libraries\AppLibrary::currencyAmountFormat($payment_summary['upi']['amount']) }}</td>
                            </tr>
                            <tr>
                                <td class="bold">Card</td>
                                <td class="text-center">{{ $payment_summary['card']['count'] }}</td>
                                <td class="text-right">{{ App\Libraries\AppLibrary::currencyAmountFormat($payment_summary['card']['amount']) }}</td>
                            </tr>
                            <tr>
                                <td class="bold">Wallet / Other</td>
                                <td class="text-center">{{ $payment_summary['wallet']['count'] }}</td>
                                <td class="text-right">{{ App\Libraries\AppLibrary::currencyAmountFormat($payment_summary['wallet']['amount']) }}</td>
                            </tr>
                            <tr>
                                <td class="bold">Split Payment</td>
                                <td class="text-center">{{ $payment_summary['split']['count'] }}</td>
                                <td class="text-right">{{ App\Libraries\AppLibrary::currencyAmountFormat($payment_summary['split']['amount']) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </td>

                {{-- RIGHT: GST Slab Breakdown --}}
                <td class="col-right">
                    <div class="section-title">GST Slab Breakdown</div>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Tax Slab</th>
                                <th class="text-right">CGST</th>
                                <th class="text-right">SGST</th>
                                <th class="text-right">Total Tax</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($gst_summary as $slab)
                                <tr>
                                    <td class="bold">{{ $slab['slab'] }}</td>
                                    <td class="text-right">{{ App\Libraries\AppLibrary::currencyAmountFormat($slab['cgst_amount']) }} ({{ $slab['cgst_rate'] }})</td>
                                    <td class="text-right">{{ App\Libraries\AppLibrary::currencyAmountFormat($slab['sgst_amount']) }} ({{ $slab['sgst_rate'] }})</td>
                                    <td class="text-right primary-val">{{ App\Libraries\AppLibrary::currencyAmountFormat($slab['total_amount']) }}</td>
                                </tr>
                            @empty
                                <tr class="empty-row">
                                    <td colspan="4">No taxable transactions recorded.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </td>
            </tr>
        </table>
    </div>

    {{-- ═══════════════════════════════════════════════════ --}}
    {{-- ROW 3 : ONLINE DELIVERY | TOP SELLING ITEMS         --}}
    {{-- ═══════════════════════════════════════════════════ --}}
    <div class="two-col-wrap">
        <table>
            <tr>
                {{-- LEFT: Online Delivery Summary --}}
                <td class="col-left">
                    <div class="section-title">Online Delivery Summary</div>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Channel</th>
                                <th class="text-center">Orders</th>
                                <th class="text-right">Sales &amp; GST</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="bold">Zomato</td>
                                <td class="text-center">{{ $online_delivery_summary['zomato_count'] }}</td>
                                <td class="text-right">
                                    {{ App\Libraries\AppLibrary::currencyAmountFormat($online_delivery_summary['zomato_sales']) }}
                                    <br><small style="color:#9CA3AF;">GST: {{ App\Libraries\AppLibrary::currencyAmountFormat($online_delivery_summary['zomato_gst']) }}</small>
                                </td>
                            </tr>
                            <tr>
                                <td class="bold">Swiggy</td>
                                <td class="text-center">{{ $online_delivery_summary['swiggy_count'] }}</td>
                                <td class="text-right">
                                    {{ App\Libraries\AppLibrary::currencyAmountFormat($online_delivery_summary['swiggy_sales']) }}
                                    <br><small style="color:#9CA3AF;">GST: {{ App\Libraries\AppLibrary::currencyAmountFormat($online_delivery_summary['swiggy_gst']) }}</small>
                                </td>
                            </tr>
                            <tr class="total-row">
                                <td colspan="2" class="bold">Total Online Sales</td>
                                <td class="text-right primary-val">{{ App\Libraries\AppLibrary::currencyAmountFormat($online_delivery_summary['total_sales']) }}</td>
                            </tr>
                            <tr class="total-row">
                                <td colspan="2" class="bold">Total Online GST</td>
                                <td class="text-right">{{ App\Libraries\AppLibrary::currencyAmountFormat($online_delivery_summary['total_gst']) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </td>

                {{-- RIGHT: Top 10 Selling Items --}}
                <td class="col-right">
                    <div class="section-title">Top 10 Selling Items</div>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Item Name</th>
                                <th class="text-right">Qty</th>
                                <th class="text-right">Revenue</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php $rank = 1; @endphp
                            @forelse ($top_selling_items as $item)
                                <tr>
                                    <td>{{ $rank++ }}</td>
                                    <td class="bold">{{ $item['item_name'] }}</td>
                                    <td class="text-right">{{ $item['qty_sold'] }}</td>
                                    <td class="text-right primary-val">{{ App\Libraries\AppLibrary::currencyAmountFormat($item['revenue']) }}</td>
                                </tr>
                            @empty
                                <tr class="empty-row">
                                    <td colspan="4">No sales recorded for items.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </td>
            </tr>
        </table>
    </div>

    <div class="footer">
        {{ $copyright ?? '' }}
    </div>

</body>
</html>
