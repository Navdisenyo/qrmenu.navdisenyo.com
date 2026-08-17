<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice - #{{ $order->order_serial_no }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            color: #1F1F39;
            margin: 0;
            padding: 20px;
        }
        .text-center { text-align: center; }
        .text-left { text-align: left; }
        .text-right { text-align: right; }
        .font-bold { font-weight: bold; }
        .mb-1 { margin-bottom: 4px; }
        .mb-2 { margin-bottom: 8px; }
        .text-sm { font-size: 14px; }
        .text-xs { font-size: 12px; }
        .w-full { width: 100%; }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        th, td {
            padding: 8px 10px;
            font-size: 12px;
            text-align: left;
        }
        .border-t-dashed { border-top: 1px dashed #aaa; }
        .border-b-dashed { border-bottom: 1px dashed #aaa; }
        .bg-gray { background-color: #f7f7f7; }
        .items-table th {
            border-bottom: 1px dashed #aaa;
            border-top: 1px dashed #aaa;
            padding: 10px;
        }
        .items-table td {
            border-bottom: 1px dashed #eee;
            vertical-align: top;
        }
        .totals-table td {
            padding: 6px 10px;
        }
        .summary-container {
            width: 100%;
            margin-bottom: 20px;
        }
        .info-table td {
            padding: 4px 10px;
            border: none;
        }
    </style>
</head>
<body>
    <div class="text-center" style="margin-bottom: 20px;">
        @if($theme_logo)
            <img src="{{ $theme_logo }}" alt="Logo" style="height: 50px; margin-bottom: 10px;" />
        @else
            <h2 class="mb-1" style="margin:0;">{{ $company['company_name'] ?? 'Restaurant' }}</h2>
        @endif
        @if(isset($order->branch))
            <p class="text-sm" style="margin:0; margin-top:5px;">{{ $order->branch->address }}</p>
            <p class="text-sm" style="margin:0; margin-top:2px;">Tel: {{ $order->branch->phone }}</p>
        @else
            <p class="text-sm" style="margin:0; margin-top:5px;">{{ $company['company_address'] ?? '' }}</p>
            <p class="text-sm" style="margin:0; margin-top:2px;">Tel: {{ $company['company_phone'] ?? '' }}</p>
        @endif
    </div>

    <table class="info-table">
        <tr>
            <td class="font-bold">Order #{{ $order->order_serial_no }}</td>
        </tr>
        <tr>
            <td>{{ \Carbon\Carbon::parse($order->order_datetime)->format('M d, Y') }}</td>
            <td class="text-right">{{ \Carbon\Carbon::parse($order->order_datetime)->format('H:i A') }}</td>
        </tr>
    </table>

    <table class="items-table">
        <thead>
            <tr>
                <th style="width: 10%">Qty</th>
                <th style="width: 60%">Item Description</th>
                <th style="width: 30%" class="text-right">Price</th>
            </tr>
        </thead>
        <tbody>
            @foreach($order->orderItems as $item)
                <tr>
                    <td class="font-bold">{{ $item->quantity }}</td>
                    <td>
                        <div class="font-bold">{{ $item->orderItem->name ?? '' }}</div>
                        @if($item->item_variations)
                            @php $variations = json_decode($item->item_variations, true); @endphp
                            @if(is_array($variations) && count($variations) > 0)
                                <div class="text-xs" style="color: #666; margin-top: 3px;">
                                    @foreach($variations as $index => $variation)
                                        {{ $variation['variation_name'] ?? '' }}: {{ $variation['name'] ?? '' }}@if(!$loop->last), @endif
                                    @endforeach
                                </div>
                            @endif
                        @endif
                        @if($item->item_extras)
                            @php $extras = json_decode($item->item_extras, true); @endphp
                            @if(is_array($extras) && count($extras) > 0)
                                <div class="text-xs" style="color: #666; margin-top: 3px;">
                                    Extras: 
                                    @foreach($extras as $index => $extra)
                                        {{ $extra['name'] ?? '' }}@if(!$loop->last), @endif
                                    @endforeach
                                </div>
                            @endif
                        @endif
                        @if($item->instruction)
                            <div class="text-xs" style="color: #666; margin-top: 3px;">
                                Note: {{ $item->instruction }}
                            </div>
                        @endif
                    </td>
                    <td class="text-right font-bold">{{ App\Libraries\AppLibrary::reportCurrencyAmountFormat($item->total_price) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals-table">
        <tr>
            <td style="width: 70%" class="text-right text-xs">SUBTOTAL:</td>
            <td style="width: 30%" class="text-right text-sm">{{ App\Libraries\AppLibrary::reportCurrencyAmountFormat($order->subtotal) }}</td>
        </tr>
        @if($order->sgst > 0)
        <tr>
            <td class="text-right text-xs">SGST:</td>
            <td class="text-right text-sm">{{ App\Libraries\AppLibrary::reportCurrencyAmountFormat($order->sgst) }}</td>
        </tr>
        <tr>
            <td class="text-right text-xs">CGST:</td>
            <td class="text-right text-sm">{{ App\Libraries\AppLibrary::reportCurrencyAmountFormat($order->cgst) }}</td>
        </tr>
        @elseif($order->total_tax > 0)
        <tr>
            <td class="text-right text-xs">TAX:</td>
            <td class="text-right text-sm">{{ App\Libraries\AppLibrary::reportCurrencyAmountFormat($order->total_tax) }}</td>
        </tr>
        @endif
        @if($order->discount > 0)
        <tr>
            <td class="text-right text-xs">DISCOUNT{{ $order->discount_type === 'percentage' && $order->discount_value ? ' ('.(float)$order->discount_value.'%)' : '' }}:</td>
            <td class="text-right text-sm">-{{ App\Libraries\AppLibrary::reportCurrencyAmountFormat($order->discount) }}</td>
        </tr>
        @endif
        @if($order->delivery_charge > 0)
        <tr>
            <td class="text-right text-xs">DELIVERY CHARGE:</td>
            <td class="text-right text-sm">{{ App\Libraries\AppLibrary::reportCurrencyAmountFormat($order->delivery_charge) }}</td>
        </tr>
        @endif
        @if($order->round_off)
        <tr>
            <td class="text-right text-xs">ROUND-OFF:</td>
            <td class="text-right text-sm">{{ App\Libraries\AppLibrary::reportCurrencyAmountFormat($order->round_off) }}</td>
        </tr>
        @endif
        <tr>
            <td class="border-t-dashed border-b-dashed text-right font-bold">TOTAL:</td>
            <td class="border-t-dashed border-b-dashed text-right font-bold" style="font-size: 16px;">{{ App\Libraries\AppLibrary::reportCurrencyAmountFormat($order->total) }}</td>
        </tr>
    </table>

    <div class="border-b-dashed" style="padding-bottom: 10px; margin-bottom: 10px;">
        <table class="info-table text-xs">
            <tr>
                <td style="width: 40%">Payment Status:</td>
                <td>{{ trans('payment_status.'. $order->payment_status, [], 'en') }}</td>
            </tr>
            @if ($order->payments && $order->payments->count() > 0)
                <tr>
                    <td style="width: 40%">Payment Methods:</td>
                    <td>
                        @foreach ($order->payments as $payment)
                            <div>{{ trans('pos_payment_method.' . $payment->payment_method) != "pos_payment_method." ? trans('pos_payment_method.' . $payment->payment_method) : 'Other' }}: {{ \App\Libraries\AppLibrary::flatAmountFormat($payment->amount) }}</div>
                        @endforeach
                    </td>
                </tr>
            @else
                <tr>
                    <td style="width: 40%">Payment Method:</td>
                    <td>{{ trans('pos_payment_method.' . $order->pos_payment_method) != "pos_payment_method." ? trans('pos_payment_method.' . $order->pos_payment_method) : trans('payment_gateway.' . $order->payment_method) }}</td>
                </tr>
            @endif
            @if($order->token)
            <tr>
                <td>Token No:</td>
                <td>#{{ $order->token }}</td>
            </tr>
            @endif
        </table>
    </div>
    
    <div class="text-center text-xs" style="margin-top: 30px;">
        <p class="mb-1">Thank You</p>
        <p>Please come again</p>
    </div>
</body>
</html>
