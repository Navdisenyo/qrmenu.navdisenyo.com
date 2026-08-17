<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice - #{{ $order->order_serial_no }}</title>
    <style>
        * {
            box-sizing: border-box;
        }
        body {
            font-family: Arial, sans-serif;
            color: #2E2F38;
            background: #fff;
            margin: 0;
            padding: 0;
        }
        .text-center { text-align: center; }
        .text-left { text-align: left; }
        .text-right { text-align: right; }
        .pb-2 { padding-bottom: 0.5rem; }
        .pb-3.5 { padding-bottom: 0.875rem; }
        .pt-2 { padding-top: 0.5rem; }
        .pt-4 { padding-top: 1rem; }
        .mt-4 { margin-top: 1rem; }
        .mb-1 { margin-bottom: 0.25rem; }
        .my-1.5 { margin-top: 0.375rem; margin-bottom: 0.375rem; }
        .py-0.5 { padding-top: 0.125rem; padding-bottom: 0.125rem; }
        .py-1 { padding-top: 0.25rem; padding-bottom: 0.25rem; }
        .py-2 { padding-top: 0.5rem; padding-bottom: 0.5rem; }
        .pl-7 { padding-left: 1.75rem; }
        .pr-1 { padding-right: 0.25rem; }
        .w-full { width: 100%; }
        .w-8 { width: 2rem; }
        .border-b { border-bottom: 1px solid; }
        .border-t { border-top: 1px solid; }
        .border-b.border-dashed { border-bottom-style: dashed; }
        .border-t.border-dashed { border-top-style: dashed; }
        .border-gray-400 { border-color: #9ca3af; }
        .text-2xl { font-size: 1.5rem; }
        .text-xl { font-size: 1.25rem; }
        .text-sm { font-size: 0.875rem; }
        .text-xs { font-size: 0.75rem; }
        .font-bold { font-weight: 700; }
        .font-semibold { font-weight: 600; }
        .font-normal { font-weight: 400; }
        .italic { font-style: italic; }
        .uppercase { text-transform: uppercase; }
        .capitalize { text-transform: capitalize; }
        @page {
            size: auto;
            margin: 0mm;
        }
        @media print {
            body {
                margin: 0;
                padding: 0;
                background: #fff;
            }
        }
    </style>
</head>
<body>
    <div style="width: 80mm; padding: 2px 10px 10px 10px; background: #fff; box-sizing: border-box; margin: 0 auto;">
        <div class="text-center pb-2">
            <h3 class="text-2xl font-bold mb-1">{{ $order->branch ? $order->branch->name : ($company['company_name'] ?? '') }}</h3>
            <h4 class="text-sm font-normal">{{ $order->branch ? $order->branch->address : ($company['company_address'] ?? '') }}</h4>
            <h5 class="text-sm font-normal">Tel: {{ $order->branch ? $order->branch->phone : ($company['company_phone'] ?? '') }}</h5>
        </div>

        <table class="w-full my-1.5">
            <tbody>
                <tr>
                    <td class="text-xs text-left py-0.5">
                        Order #{{ $order->order_serial_no }}
                        @if($order->kot_token_no)
                            | Token No: {{ $order->kot_token_no }}
                        @elseif($order->token)
                            | Token No: {{ $order->token }}
                        @endif
                    </td>
                    <td class="text-xs text-right py-0.5 font-semibold">
                        @if($order->order_type == \App\Enums\OrderType::DELIVERY)
                            DELIVERY
                        @elseif($order->order_type == \App\Enums\OrderType::TAKEAWAY)
                            TAKEAWAY
                        @elseif($order->order_type == \App\Enums\OrderType::POS)
                            POS
                        @else
                            DINE-IN
                        @endif
                    </td>
                </tr>
                <tr>
                    <td class="text-xs text-left py-0.5">{{ \App\Libraries\AppLibrary::date($order->order_datetime) }}</td>
                    <td class="text-xs text-right py-0.5">{{ \App\Libraries\AppLibrary::time($order->order_datetime) }}</td>
                </tr>
            </tbody>
        </table>

        <table class="w-full">
            <thead class="border-t border-b border-dashed border-gray-400">
                <tr>
                    <th scope="col" style="font-weight: normal; font-size: 11px; text-transform: capitalize; text-align: left; width: 15%; padding: 4px 0;">
                        Qty
                    </th>
                    <th scope="col" style="font-weight: normal; font-size: 11px; text-transform: capitalize; text-align: left; width: 55%; padding: 4px 0;">
                        Item Description
                    </th>
                    <th scope="col" style="font-weight: normal; font-size: 11px; text-transform: capitalize; text-align: right; width: 30%; padding: 4px 0;">
                        Price
                    </th>
                </tr>
            </thead>
            <tbody class="border-b border-dashed border-gray-400">
                @foreach($order->orderItems as $item)
                    <tr>
                        <td style="text-align: left; vertical-align: top; font-size: 11px; width: 15%; padding: 4px 0;">
                            {{ $item->quantity }}
                        </td>
                        <td style="text-align: left; vertical-align: top; font-size: 11px; width: 55%; padding: 4px 0;">
                            <span style="font-weight: bold; text-transform: capitalize;">{{ $item->orderItem->name ?? '' }}</span>
                            @if($item->decoded_variations && count((array)$item->decoded_variations) > 0)
                                <p class="text-xs leading-5 font-normal" style="max-width: 200px; margin: 0;">
                                    @foreach((array)$item->decoded_variations as $v)
                                        {{ $v->variation_name ?? $v->name ?? '' }}: {{ $v->name ?? $v->value ?? '' }}<br/>
                                    @endforeach
                                </p>
                            @endif
                            @if($item->decoded_extras && count((array)$item->decoded_extras) > 0)
                                <p class="text-xs leading-5 font-normal" style="max-width: 200px; margin: 0;">
                                    Extras:
                                    @foreach((array)$item->decoded_extras as $e)
                                        {{ $e->name ?? $e->value ?? '' }} &nbsp;
                                    @endforeach
                                </p>
                            @endif
                            @if($item->instruction)
                                <p class="text-xs leading-5 font-normal" style="max-width: 200px; margin: 0; font-style: italic;">
                                    Instruction: {{ $item->instruction }}
                                </p>
                            @endif
                        </td>
                        <td style="text-align: right; vertical-align: top; font-size: 11px; width: 30%; padding: 4px 0;">
                            {{ \App\Libraries\AppLibrary::currencyAmountFormat($item->total_price) }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="py-2 pl-7">
            <table class="w-full">
                <tbody>
                    <tr>
                        <td class="text-xs text-left py-0.5 uppercase">Subtotal:</td>
                        <td class="text-xs text-right py-0.5">{{ \App\Libraries\AppLibrary::currencyAmountFormat($order->subtotal) }}</td>
                    </tr>
                    @if($order->sgst > 0)
                        <tr>
                            <td class="text-xs text-left py-0.5 uppercase">SGST:</td>
                            <td class="text-xs text-right py-0.5">{{ \App\Libraries\AppLibrary::currencyAmountFormat($order->sgst) }}</td>
                        </tr>
                        <tr>
                            <td class="text-xs text-left py-0.5 uppercase">CGST:</td>
                            <td class="text-xs text-right py-0.5">{{ \App\Libraries\AppLibrary::currencyAmountFormat($order->cgst) }}</td>
                        </tr>
                    @elseif($order->total_tax > 0)
                        <tr>
                            <td class="text-xs text-left py-0.5 uppercase">Total Tax:</td>
                            <td class="text-xs text-right py-0.5">{{ \App\Libraries\AppLibrary::currencyAmountFormat($order->total_tax) }}</td>
                        </tr>
                    @endif
                    @if($order->delivery_charge > 0)
                        <tr>
                            <td class="text-xs text-left py-0.5 uppercase">Delivery Charge:</td>
                            <td class="text-xs text-right py-0.5">{{ \App\Libraries\AppLibrary::currencyAmountFormat($order->delivery_charge) }}</td>
                        </tr>
                    @endif
                    @if($order->discount > 0)
                        <tr>
                            <td class="text-xs text-left py-0.5 uppercase">Discount:</td>
                            <td class="text-xs text-right py-0.5">{{ \App\Libraries\AppLibrary::currencyAmountFormat($order->discount) }}</td>
                        </tr>
                    @endif
                    @if($order->round_off)
                        <tr>
                            <td class="text-xs text-left py-0.5 uppercase">Round-off:</td>
                            <td class="text-xs text-right py-0.5">{{ \App\Libraries\AppLibrary::currencyAmountFormat($order->round_off) }}</td>
                        </tr>
                    @endif
                    <tr>
                        <td class="text-xs text-left py-0.5 font-bold uppercase">Total:</td>
                        <td class="text-xs text-right py-0.5 font-bold">{{ \App\Libraries\AppLibrary::currencyAmountFormat($order->total) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="text-xs py-2 border-t border-b border-dashed border-gray-400">
            <table class="w-full">
                <tbody>
                    <tr>
                        <td class="pt-1 pb-1 pr-1">
                            Order Type:
                            @if($order->order_type == \App\Enums\OrderType::DELIVERY)
                                DELIVERY
                            @elseif($order->order_type == \App\Enums\OrderType::TAKEAWAY)
                                TAKEAWAY
                            @elseif($order->order_type == \App\Enums\OrderType::POS)
                                POS
                            @else
                                DINING TABLE
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td class="pt-1 pb-1 pr-1 align-top text-start">
                            Payment Type: {{ $order->transaction ? $order->transaction->payment_method : 'Cash' }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        @if($order->branch && $order->branch->google_review_url)
            <div class="text-center pt-2 pb-2" style="border-top: 1px dashed #9ca3af; border-bottom: 1px dashed #9ca3af; padding: 8px 0; margin: 10px 0;">
                <p style="font-size: 10px; font-weight: bold; margin: 0 0 5px 0; color: #2E2F38;">Scan for Payment / Feedback</p>
                <img src="{{ $order->branch->google_review_url }}" style="width: 100px; height: 100px; object-fit: contain;" alt="QR" />
            </div>
        @endif

        <div class="text-center pt-2">
            <p style="font-size: 11px; font-weight: normal; margin: 0; padding: 0; color: #6E7191;">
                Powered by {{ $order->branch ? $order->branch->name : ($company['company_name'] ?? '') }}
            </p>
        </div>
    </div>

    <script>
        window.onload = function() {
            setTimeout(function() {
                window.print();
            }, 500);
        };

        window.onafterprint = function() {
            window.parent.postMessage({
                type: 'PRINT_COMPLETED',
                target: 'invoice',
                orderId: '{{ $order->id }}'
            }, '*');
        };
    </script>
</body>
</html>
