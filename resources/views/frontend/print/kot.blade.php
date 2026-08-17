<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>KOT - #{{ $order->order_serial_no }}</title>
    <style>
        /* Thermal Printer Optimized Styles for KOT */
        * {
            box-sizing: border-box;
            font-family: 'Arial', sans-serif;
            margin: 0;
            padding: 0;
        }
        body {
            background-color: #ffffff;
            color: #000000;
            font-size: 13px;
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
        .uppercase {
            text-transform: uppercase;
        }
        .capitalize {
            text-transform: capitalize;
        }
        
        .header {
            padding-bottom: 8px;
            border-bottom: 2px dashed #000000;
            margin-bottom: 8px;
        }
        .header h3 {
            font-size: 22px;
            font-weight: bold;
            letter-spacing: 2px;
            margin-bottom: 4px;
        }
        .header h4 {
            font-size: 13px;
            font-weight: bold;
            margin-bottom: 2px;
        }

        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
        }
        .meta-table td {
            font-size: 12px;
            padding: 2px 0;
        }

        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
        }
        .items-table th {
            border-top: 2px dashed #000000;
            border-bottom: 2px dashed #000000;
            font-size: 13px;
            font-weight: bold;
            padding: 6px 0;
            text-align: left;
        }
        .items-table td {
            font-size: 13px;
            padding: 6px 0;
            vertical-align: top;
            border-bottom: 1px dashed #cccccc;
        }
        .items-table tbody tr:last-child td {
            border-bottom: 2px dashed #000000;
        }

        /* Bottom feed spacing to ensure cutter doesn't clip content */
        .bottom-spacing {
            height: 90px;
            clear: both;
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
        }
    </style>
</head>
<body>
    <div class="print-container">
        <!-- Header -->
        <div class="header text-center">
            <h3>KOT</h3>
            <h4>Order #{{ $order->order_serial_no }}</h4>
            @if($order->diningTable)
                <h4 style="font-size: 16px; margin-top: 4px;">Table: {{ $order->diningTable->name }}</h4>
            @elseif($order->table_name)
                <h4 style="font-size: 16px; margin-top: 4px;">Table: {{ $order->table_name }}</h4>
            @endif
            @if($order->token)
                <h4 style="font-size: 16px; margin-top: 4px;">Token: #{{ $order->token }}</h4>
            @endif
        </div>

        <!-- Meta Information -->
        <table class="meta-table">
            <tbody>
                <tr>
                    <td class="text-left font-bold">
                        Type: 
                        @php
                            $orderTypes = [1 => 'Dining Table', 2 => 'Takeaway', 3 => 'Delivery'];
                            $isZomatoSwiggy = ($order->order_type == 3) && (in_array(strtolower($order->pos_payment_note), ['zomato', 'swiggy']));
                        @endphp
                        @if($isZomatoSwiggy)
                            {{ ucfirst($order->pos_payment_note) }}
                        @else
                            {{ $orderTypes[(int)$order->order_type] ?? 'Dining Table' }}
                        @endif
                    </td>
                    <td class="text-right">
                        {{ \App\Libraries\AppLibrary::date($order->order_datetime) }} {{ \App\Libraries\AppLibrary::time($order->order_datetime) }}
                    </td>
                </tr>
            </tbody>
        </table>

        <!-- Items Table -->
        <table class="items-table">
            <thead>
                <tr>
                    <th style="width: 20%; font-size: 14px;">Qty</th>
                    <th style="width: 80%; font-size: 14px;">Item Description</th>
                </tr>
            </thead>
            <tbody>
                @if($order->orderItems && count($order->orderItems) > 0)
                    @foreach($order->orderItems as $item)
                        <tr>
                            <td class="text-left font-bold" style="font-size: 15px;">{{ $item->quantity }}</td>
                            <td class="text-left">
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
                                    <div style="font-size: 11px; font-weight: bold; font-style: italic; color: #ff0000; margin-top: 3px; border-left: 2px solid #ff0000; padding-left: 4px;">
                                        Inst: {{ $item->instruction }}
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                @endif
            </tbody>
        </table>

        <!-- Bottom feed spacing for cutter -->
        <div class="bottom-spacing"></div>
    </div>

    <script>
        window.addEventListener('DOMContentLoaded', () => {
            window.print();
        });
    </script>
</body>
</html>
