<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>KOT - #{{ $order->order_serial_no }}</title>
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
    <div style="width: 80mm; padding: 2px 10px 10px 10px; background: white; box-sizing: border-box; margin: 0 auto;">
        <div class="text-center pb-2" style="padding-bottom: 4px; margin-bottom: 8px;">
            <span style="font-size: 18px; font-weight: bold; text-transform: uppercase; display: inline-block;">K.O.T</span>
            @if($order->kot_token_no)
                <span style="font-size: 14px; font-weight: 600; display: inline-block;">&nbsp;|&nbsp;Token No: {{ $order->kot_token_no }}</span>
            @elseif($order->token)
                <span style="font-size: 14px; font-weight: 600; display: inline-block;">&nbsp;|&nbsp;Token No: {{ $order->token }}</span>
            @endif
            <span style="font-size: 14px; font-weight: 600; display: inline-block;">
                &nbsp;|&nbsp;Type: 
                @if($order->order_type == \App\Enums\OrderType::DELIVERY)
                    DELIVERY
                @elseif($order->order_type == \App\Enums\OrderType::TAKEAWAY)
                    TAKEAWAY
                @elseif($order->order_type == \App\Enums\OrderType::POS)
                    POS
                @else
                    DINING TABLE
                @endif
                @if($order->order_type == \App\Enums\OrderType::DELIVERY && ($order->pos_payment_note == 'zomato' || $order->pos_payment_note == 'swiggy' || $order->pos_payment_note == 'Zomato' || $order->pos_payment_note == 'Swiggy'))
                    ({{ $order->pos_payment_note }})
                @endif
            </span>
            @if($order->diningTable || request()->has('batch'))
                <div style="font-size: 14px; margin-top: 4px; font-weight: 600;">
                    @if($order->diningTable)
                        <span>Table: {{ $order->diningTable->name }}</span>
                    @endif
                    @if(request()->has('batch'))
                        <span>&nbsp;&nbsp;KOT #{{ (int)request('batch') + 1 }}</span>
                    @endif
                </div>
            @endif
        </div>
        
        <table class="w-full my-1.5">
            <tbody>
                <tr>
                    <td class="text-xs text-left py-0.5 font-semibold">Order #{{ $order->order_serial_no }}</td>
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
                    <th scope="col" class="py-1 font-normal text-xs capitalize text-left w-8">
                        Qty
                    </th>
                    <th scope="col" class="py-1 font-normal text-xs capitalize text-left">
                        Item Description
                    </th>
                </tr>
            </thead>
            <tbody class="border-b border-dashed border-gray-400">
                @foreach($order->orderItems as $item)
                    <tr>
                        <td class="text-left font-bold align-top py-1 text-sm">
                            {{ $item->quantity }}
                        </td>
                        <td class="text-left font-normal align-top py-1 text-sm">
                            <span class="font-bold capitalize">{{ $item->orderItem->name ?? '' }}</span>
                            @if(count((array)$item->decoded_variations) > 0)
                                <p class="text-xs leading-5 font-normal text-heading" style="max-width: 200px; margin: 0;">
                                    @foreach((array)$item->decoded_variations as $v)
                                        {{ $v->variation_name ?? $v->attribute_name ?? '' }}: {{ $v->name ?? $v->value ?? '' }} &nbsp;
                                    @endforeach
                                </p>
                            @endif
                            @if(count((array)$item->decoded_extras) > 0)
                                <p class="text-xs leading-5 font-normal text-heading" style="max-width: 200px; margin: 0;">
                                    Extras:
                                    @foreach((array)$item->decoded_extras as $e)
                                        {{ $e->name ?? $e->value ?? '' }} &nbsp;
                                    @endforeach
                                </p>
                            @endif
                            @if($item->instruction)
                                <p class="text-xs leading-5 font-normal text-heading italic" style="max-width: 200px; margin: 0;">
                                    Inst: {{ $item->instruction }}
                                </p>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div style="border-top: 1px dashed #000; margin-top: 8px; padding-top: 8px; font-size: 13px;">
            <table class="w-full">
                <tbody>
                    <tr>
                        <td class="text-xs text-left py-0.5 font-bold uppercase">Payment Type:</td>
                        <td class="text-xs text-right py-0.5 font-semibold">{{ $order->transaction ? $order->transaction->payment_method : 'Cash' }}</td>
                    </tr>
                    <tr>
                        <td class="text-xs text-left py-0.5 font-bold uppercase">Total Amount:</td>
                        <td class="text-xs text-right py-0.5 font-bold">{{ \App\Libraries\AppLibrary::currencyAmountFormat($order->total) }}</td>
                    </tr>
                </tbody>
            </table>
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
                target: 'kot',
                orderId: '{{ $order->id }}'
            }, '*');
        };
    </script>
</body>
</html>
