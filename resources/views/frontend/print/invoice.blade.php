<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice - #{{ $order->order_serial_no }}</title>
    <style>
        /* Thermal Printer Optimized Styles */
        * {
            box-sizing: border-box;
            font-family: 'Arial', sans-serif;
            margin: 0;
            padding: 0;
        }
        body {
            background-color: #ffffff;
            color: #000000;
            font-size: 12px;
            line-height: 1.4;
            -webkit-print-color-adjust: exact;
        }
        .print-container {
            width: 80mm;
            max-width: 80mm;
            padding: 2mm 4mm;
            margin: 0 auto;
            word-wrap: break-word;
        }
        .text-center {
            text-align: center;
        }
        .text-right {
            text-align: right;
        }
        .text-left {
            text-align: left;
        }
        .font-bold {
            font-weight: bold;
        }
        .font-normal {
            font-weight: normal;
        }
        .uppercase {
            text-transform: uppercase;
        }
        .capitalize {
            text-transform: capitalize;
        }
        .italic {
            font-style: italic;
        }
        
        .header {
            padding-bottom: 8px;
            border-bottom: 1px dashed #000000;
            margin-bottom: 8px;
        }
        .header h3 {
            font-size: 18px;
            font-weight: bold;
            margin-bottom: 2px;
        }
        .header h4, .header h5 {
            font-size: 12px;
            font-weight: normal;
            margin-bottom: 1px;
            color: #333333;
        }

        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 6px;
        }
        .meta-table td {
            font-size: 11px;
            padding: 1px 0;
        }

        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
        }
        .items-table th {
            border-top: 1px dashed #000000;
            border-bottom: 1px dashed #000000;
            font-size: 11px;
            font-weight: normal;
            padding: 4px 0;
            text-align: left;
        }
        .items-table td {
            font-size: 11px;
            padding: 4px 0;
            vertical-align: top;
        }
        .items-table tbody tr {
            border-bottom: 1px dashed #e0e0e0;
        }
        .items-table tbody tr:last-child {
            border-bottom: 1px dashed #000000;
        }

        .totals-container {
            padding-left: 20px;
            margin-bottom: 8px;
        }
        .totals-table {
            width: 100%;
            border-collapse: collapse;
        }
        .totals-table td {
            font-size: 11px;
            padding: 2px 0;
        }

        .payment-info {
            border-top: 1px dashed #000000;
            border-bottom: 1px dashed #000000;
            padding: 6px 0;
            margin-bottom: 8px;
            font-size: 11px;
        }
        .payment-info table {
            width: 100%;
            border-collapse: collapse;
        }
        .payment-info td {
            padding: 1px 0;
        }

        .token-header {
            font-size: 16px;
            font-weight: bold;
            text-align: center;
            padding: 6px 0;
            border-bottom: 1px dashed #000000;
            margin-bottom: 8px;
        }

        .footer {
            text-align: center;
            padding-top: 4px;
            font-size: 11px;
        }
        .footer p {
            margin-bottom: 2px;
        }

        /* Bottom feed spacing to ensure cutter doesn't clip content */
        .bottom-spacing {
            height: 90px;
            clear: both;
        }

        .page-break {
            page-break-after: always;
            break-after: page;
        }

        @media print {
            @page {
                size: 80mm auto;
                margin: 0;
            }
            body {
                margin: 0;
                padding: 0;
            }
            .print-container {
                width: 80mm;
                padding: 2mm 4mm;
                margin: 0;
            }
            .page-break {
                page-break-after: always;
                break-after: page;
            }
            .no-print {
                display: none !important;
            }
        }
    </style>
</head>
<body>
    <div class="print-container">
        <!-- Header -->
        <div class="header text-center">
            @if($order->branch)
                <h3>{{ $order->branch->name }}</h3>
                <h4>{{ $order->branch->address }}</h4>
                <h5>Tel: {{ $order->branch->phone }}</h5>
            @else
                <h3>{{ $company['company_name'] ?? '' }}</h3>
                <h4>{{ $company['company_address'] ?? '' }}</h4>
                <h5>Tel: {{ $company['company_phone'] ?? '' }}</h5>
            @endif
        </div>

        <!-- Meta Information -->
        <table class="meta-table">
            <tbody>
                <tr>
                    <td class="text-left font-bold">Order #{{ $order->order_serial_no }}</td>
                </tr>
                <tr>
                    <td class="text-left">{{ \App\Libraries\AppLibrary::date($order->order_datetime) }}</td>
                    <td class="text-right">{{ \App\Libraries\AppLibrary::time($order->order_datetime) }}</td>
                </tr>
            </tbody>
        </table>

        <!-- Items Table -->
        <table class="items-table">
            <thead>
                <tr>
                    <th style="width: 15%;">Qty</th>
                    <th style="width: 55%;">Item Description</th>
                    <th style="width: 30%; text-align: right;">Price</th>
                </tr>
            </thead>
            <tbody>
                @if($order->orderItems && count($order->orderItems) > 0)
                    @foreach($order->orderItems as $item)
                        <tr>
                            <td class="text-left">{{ $item->quantity }}</td>
                            <td class="text-left">
                                <span class="font-bold capitalize">{{ $item->orderItem->name ?? '' }}</span>
                                
                                @php
                                    $variations = json_decode($item->item_variations, true);
                                    $extras = json_decode($item->item_extras, true);
                                @endphp

                                @if(is_array($variations) && count($variations) > 0)
                                    <div style="font-size: 10px; color: #555; margin-top: 1px;">
                                        @foreach($variations as $index => $v)
                                            {{ $v['variation_name'] ?? '' }}: {{ $v['name'] ?? '' }}{{ $index + 1 < count($variations) ? ', ' : '' }}
                                        @endforeach
                                    </div>
                                @endif

                                @if(is_array($extras) && count($extras) > 0)
                                    <div style="font-size: 10px; color: #555; margin-top: 1px;">
                                        Extras:
                                        @foreach($extras as $index => $e)
                                            {{ $e['name'] ?? '' }}{{ $index + 1 < count($extras) ? ', ' : '' }}
                                        @endforeach
                                    </div>
                                @endif

                                @if($item->instruction)
                                    <div style="font-size: 10px; color: #555; font-style: italic; margin-top: 1px;">
                                        Inst: {{ $item->instruction }}
                                    </div>
                                @endif
                            </td>
                            <td class="text-right">
                                {{ \App\Libraries\AppLibrary::currencyAmountFormat($item->total_price) }}
                            </td>
                        </tr>
                    @endforeach
                @endif
            </tbody>
        </table>

        <!-- Totals -->
        <div class="totals-container">
            <table class="totals-table">
                <tbody>
                    <tr>
                        <td class="text-left uppercase">Subtotal:</td>
                        <td class="text-right font-bold">{{ \App\Libraries\AppLibrary::currencyAmountFormat($order->subtotal) }}</td>
                    </tr>
                    @if($order->sgst > 0)
                        <tr>
                            <td class="text-left uppercase">SGST:</td>
                            <td class="text-right font-bold">{{ \App\Libraries\AppLibrary::currencyAmountFormat($order->sgst) }}</td>
                        </tr>
                        <tr>
                            <td class="text-left uppercase">CGST:</td>
                            <td class="text-right font-bold">{{ \App\Libraries\AppLibrary::currencyAmountFormat($order->cgst) }}</td>
                        </tr>
                    @elseif($order->total_tax > 0)
                        <tr>
                            <td class="text-left uppercase">Total Tax:</td>
                            <td class="text-right font-bold">{{ \App\Libraries\AppLibrary::currencyAmountFormat($order->total_tax) }}</td>
                        </tr>
                    @endif
                    @if($order->delivery_charge && (float)$order->delivery_charge > 0)
                        <tr>
                            <td class="text-left uppercase">Delivery Charge:</td>
                            <td class="text-right font-bold">{{ \App\Libraries\AppLibrary::currencyAmountFormat($order->delivery_charge) }}</td>
                        </tr>
                    @endif
                    @if($order->extra_charge && (float)$order->extra_charge > 0)
                        <tr>
                            <td class="text-left uppercase">Extra Charge:</td>
                            <td class="text-right font-bold">{{ \App\Libraries\AppLibrary::currencyAmountFormat($order->extra_charge) }}</td>
                        </tr>
                    @endif
                    @if($order->discount && (float)$order->discount > 0)
                        <tr>
                            <td class="text-left uppercase">Discount{{ $order->discount_type === 'percentage' && $order->discount_value ? ' ('.(float)$order->discount_value.'%)' : '' }}:</td>
                            <td class="text-right font-bold">{{ \App\Libraries\AppLibrary::currencyAmountFormat($order->discount) }}</td>
                        </tr>
                    @endif
                    @if($order->round_off)
                        <tr>
                            <td class="text-left uppercase">Round-off:</td>
                            <td class="text-right font-bold">{{ \App\Libraries\AppLibrary::currencyAmountFormat($order->round_off) }}</td>
                        </tr>
                    @endif
                    <tr style="border-top: 1px solid #000000;">
                        <td class="text-left font-bold uppercase" style="padding-top: 4px; font-size: 12px;">Total:</td>
                        <td class="text-right font-bold" style="padding-top: 4px; font-size: 12px;">
                            {{ \App\Libraries\AppLibrary::currencyAmountFormat($order->total) }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Payment & Type Info -->
        <div class="payment-info">
            <table>
                <tbody>
                    <tr>
                        <td class="text-left">
                            Order Type: 
                            @php
                                $orderTypes = [1 => 'Dining Table', 2 => 'Takeaway', 3 => 'Delivery'];
                                $isZomatoSwiggy = ($order->order_type == 3) && (in_array(strtolower($order->pos_payment_note), ['zomato', 'swiggy']));
                            @endphp
                            <span class="font-bold">
                                @if($isZomatoSwiggy)
                                    {{ ucfirst($order->pos_payment_note) }}
                                @else
                                    {{ $orderTypes[(int)$order->order_type] ?? 'Dining Table' }}
                                @endif
                            </span>
                        </td>
                    </tr>
                    <tr>
                        <td class="text-left">
                            Payment Type:
                            @php
                                $paymentMethods = [1 => 'Cash', 2 => 'Card', 3 => 'Mobile Banking', 4 => 'Other'];
                            @endphp
                            <span class="font-bold">
                                @if($order->payments && count($order->payments) > 0)
                                    @foreach($order->payments as $index => $payment)
                                        {{ $paymentMethods[(int)$payment->payment_method] ?? 'Other' }}: {{ \App\Libraries\AppLibrary::currencyAmountFormat($payment->amount) }}{{ $index + 1 < count($order->payments) ? ', ' : '' }}
                                    @endforeach
                                @else
                                    {{ $paymentMethods[(int)$order->pos_payment_method] ?? 'Other' }}
                                @endif
                            </span>
                        </td>
                        
                        @php
                            $cashBack = (float)($order->cash_back_amount ?? 0);
                            $roundOff = (float)($order->round_off ?? 0);
                            $effectiveCashBack = $cashBack - $roundOff;
                        @endphp
                        @if($effectiveCashBack > 0.001)
                            <td class="text-right">
                                <div>Cash: {{ \App\Libraries\AppLibrary::currencyAmountFormat($order->pos_received_amount) }}</div>
                                <div class="font-bold">Change: {{ \App\Libraries\AppLibrary::currencyAmountFormat($effectiveCashBack) }}</div>
                            </td>
                        @endif
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Token Number -->
        @if($order->token)
            <div class="token-header uppercase">
                Token #{{ $order->token }}
            </div>
        @endif

        <!-- Footer -->
        <div class="footer text-center">
            <p class="font-bold">Thank You</p>
            <p>Please Come Again</p>
            <p style="font-size: 8px; color: #555; margin-top: 10px;">Powered by {{ $order->branch ? $order->branch->name : ($company['company_name'] ?? '') }}</p>
        </div>

        <!-- Bottom feed spacing for cutter -->
        <div class="bottom-spacing"></div>
    </div>

    <!-- K.O.T Section for Dine-in, Takeaway & Delivery orders -->
    @php
        $isDining = $order->order_type == 1;
        $isTakeaway = $order->order_type == 2;
        $isDelivery = $order->order_type == 3;
        $orderTypes = [1 => 'Dining Table', 2 => 'Takeaway', 3 => 'Delivery'];
        $isZomatoSwiggy = ($order->order_type == 3) && (in_array(strtolower($order->pos_payment_note), ['zomato', 'swiggy']));
    @endphp

    @if($isDining || $isTakeaway || $isDelivery)
        <div class="page-break"></div>
        
        <div class="print-container">
            <div class="header text-center">
                <h3 style="font-size: 20px; font-weight: bold; text-transform: uppercase;">K.O.T</h3>
                @if($order->diningTable)
                    <h4 style="font-size: 14px; font-weight: bold; margin-top: 4px;">Table: {{ $order->diningTable->name }}</h4>
                @endif
                @if($order->token)
                    <h4 style="font-size: 14px; font-weight: bold; margin-top: 4px;">Token No: {{ $order->token }}</h4>
                @endif
                <h4 style="font-size: 12px; font-weight: normal; margin-top: 2px;">
                    Type: 
                    @if($isZomatoSwiggy)
                        {{ ucfirst($order->pos_payment_note) }}
                    @else
                        {{ $orderTypes[(int)$order->order_type] ?? 'Dining Table' }}
                    @endif
                </h4>
            </div>

            <!-- KOT Meta Info -->
            <table class="meta-table">
                <tbody>
                    <tr>
                        <td class="text-left font-bold">Order #{{ $order->order_serial_no }}</td>
                    </tr>
                    <tr>
                        <td class="text-left">{{ \App\Libraries\AppLibrary::date($order->order_datetime) }}</td>
                        <td class="text-right">{{ \App\Libraries\AppLibrary::time($order->order_datetime) }}</td>
                    </tr>
                </tbody>
            </table>

            <!-- KOT Items Table -->
            <table class="items-table">
                <thead>
                    <tr>
                        <th style="width: 20%; font-size: 13px; font-weight: bold; border-top: 1px dashed #000000; border-bottom: 1px dashed #000000;">Qty</th>
                        <th style="width: 80%; font-size: 13px; font-weight: bold; border-top: 1px dashed #000000; border-bottom: 1px dashed #000000;">Item Description</th>
                    </tr>
                </thead>
                <tbody>
                    @if($order->orderItems && count($order->orderItems) > 0)
                        @foreach($order->orderItems as $item)
                            <tr>
                                <td class="text-left font-bold" style="font-size: 15px; padding: 6px 0;">{{ $item->quantity }}</td>
                                <td class="text-left" style="padding: 6px 0;">
                                    <span class="font-bold capitalize" style="font-size: 14px;">{{ $item->orderItem->name ?? '' }}</span>
                                    
                                    @php
                                        $variations = json_decode($item->item_variations, true);
                                        $extras = json_decode($item->item_extras, true);
                                    @endphp

                                    @if(is_array($variations) && count($variations) > 0)
                                        <div style="font-size: 11px; font-weight: bold; color: #333; margin-top: 2px;">
                                            @foreach($variations as $index => $v)
                                                {{ $v['variation_name'] ?? '' }}: {{ $v['name'] ?? '' }}{{ $index + 1 < count($variations) ? ', ' : '' }}
                                            @endforeach
                                        </div>
                                    @endif

                                    @if(is_array($extras) && count($extras) > 0)
                                        <div style="font-size: 11px; font-weight: bold; color: #333; margin-top: 2px;">
                                            Extras:
                                            @foreach($extras as $index => $e)
                                                {{ $e['name'] ?? '' }}{{ $index + 1 < count($extras) ? ', ' : '' }}
                                            @endforeach
                                        </div>
                                    @endif

                                    @if($item->instruction)
                                        <div style="font-size: 11px; font-weight: bold; font-style: italic; color: #ff0000; margin-top: 4px; border-left: 2px solid #ff0000; padding-left: 4px;">
                                            Inst: {{ $item->instruction }}
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    @endif
                </tbody>
            </table>

            <!-- Bottom feed spacing for KOT cutter -->
            <div class="bottom-spacing"></div>
        </div>
    @endif

    <script>
        window.addEventListener('DOMContentLoaded', () => {
            window.print();
        });
    </script>
</body>
</html>
