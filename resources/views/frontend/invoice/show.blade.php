<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice - #{{ $order->order_serial_no }}</title>
</head>

<body style="background-color: #f7f7f7; font-family: Arial, sans-serif;">
    <div
        style="max-width: 400px; margin: 2rem auto; padding: 1rem; background: #fff; box-shadow: 0 4px 6px rgba(0,0,0,0.1); border-radius: 8px;">

        <div style="text-align: center; border-bottom: 1px dashed #ccc; padding-bottom: 1rem; margin-bottom: 1rem;">
            @if($theme_logo)
                <img src="{{ $theme_logo }}" alt="Logo" style="height: 50px; margin-bottom: 10px;" />
            @endif
            <h3 style="margin: 0 0 0.5rem 0; font-size: 1.5rem; color: #333;">
                {{ $order->branch ? $order->branch->name : ($company['company_name'] ?? '') }}
            </h3>
            @if($order->branch)
                <p style="margin: 0; font-size: 0.9rem; color: #666;">{{ $order->branch->address }}</p>
                <p style="margin: 0; font-size: 0.9rem; color: #666;">Tel: {{ $order->branch->phone }}</p>
            @else
                <p style="margin: 0; font-size: 0.9rem; color: #666;">{{ $company['company_address'] ?? '' }}</p>
                <p style="margin: 0; font-size: 0.9rem; color: #666;">Tel: {{ $company['company_phone'] ?? '' }}</p>
            @endif
        </div>

        <table style="width: 100%; border-collapse: collapse; margin-bottom: 1rem;">
            <tr>
                <td style="font-size: 0.85rem; color: #666; padding-bottom: 0.5rem;">Order
                    #{{ $order->order_serial_no }}
                </td>
            </tr>
            <tr>
                <td style="font-size: 0.85rem; color: #666;">
                    {{ \App\Libraries\AppLibrary::date($order->order_datetime) }}
                </td>
                <td style="font-size: 0.85rem; color: #666; text-align: right;">
                    {{ \App\Libraries\AppLibrary::time($order->order_datetime) }}
                </td>
            </tr>
        </table>

        <table
            style="width: 100%; border-collapse: collapse; margin-bottom: 1rem; border-top: 1px dashed #ccc; border-bottom: 1px dashed #ccc;">
            <thead>
                <tr>
                    <th
                        style="text-align: left; font-size: 0.85rem; font-weight: normal; color: #666; padding: 0.5rem 0;">
                        Qty</th>
                    <th style="padding: 0.5rem 0;">
                        <div
                            style="display: flex; justify-content: space-between; font-size: 0.85rem; font-weight: normal; color: #666;">
                            <span>Item Description</span>
                            <span>Price</span>
                        </div>
                    </th>
                </tr>
            </thead>
            <tbody>
                @foreach($order->orderItems as $item)
                    <tr>
                        <td style="vertical-align: top; padding: 0.5rem 0; font-size: 0.85rem; color: #333;">
                            {{ $item->quantity }}
                        </td>
                        <td style="vertical-align: top; padding: 0.5rem 0;">
                            <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                                <span
                                    style="font-size: 0.9rem; color: #333; font-weight: 500;">{{ $item->orderItem->name ?? '' }}</span>
                                <span
                                    style="font-size: 0.85rem; color: #333;">{{ \App\Libraries\AppLibrary::currencyAmountFormat($item->total_price) }}</span>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <table style="width: 100%; border-collapse: collapse; margin-bottom: 1rem;">
            <tbody>
                <tr>
                    <td style="font-size: 0.85rem; color: #666; padding: 0.2rem 0; text-transform: uppercase;">Subtotal:
                    </td>
                    <td style="font-size: 0.85rem; color: #333; text-align: right; font-weight: 500;">
                        {{ \App\Libraries\AppLibrary::currencyAmountFormat($order->subtotal) }}
                    </td>
                </tr>
                @if($order->sgst > 0)
                    <tr>
                        <td style="font-size: 0.85rem; color: #666; padding: 0.2rem 0; text-transform: uppercase;">SGST:
                        </td>
                        <td style="font-size: 0.85rem; color: #333; text-align: right; font-weight: 500;">
                            {{ \App\Libraries\AppLibrary::currencyAmountFormat($order->sgst) }}
                        </td>
                    </tr>
                    <tr>
                        <td style="font-size: 0.85rem; color: #666; padding: 0.2rem 0; text-transform: uppercase;">CGST:
                        </td>
                        <td style="font-size: 0.85rem; color: #333; text-align: right; font-weight: 500;">
                            {{ \App\Libraries\AppLibrary::currencyAmountFormat($order->cgst) }}
                        </td>
                    </tr>
                @elseif($order->total_tax > 0)
                    <tr>
                        <td style="font-size: 0.85rem; color: #666; padding: 0.2rem 0; text-transform: uppercase;">Total
                            Tax:
                        </td>
                        <td style="font-size: 0.85rem; color: #333; text-align: right; font-weight: 500;">
                            {{ \App\Libraries\AppLibrary::currencyAmountFormat($order->total_tax) }}
                        </td>
                    </tr>
                @endif
                @if($order->delivery_charge > 0)
                    <tr>
                        <td style="font-size: 0.85rem; color: #666; padding: 0.2rem 0; text-transform: uppercase;">Delivery
                            Charge:
                        </td>
                        <td style="font-size: 0.85rem; color: #333; text-align: right; font-weight: 500;">
                            {{ \App\Libraries\AppLibrary::currencyAmountFormat($order->delivery_charge) }}
                        </td>
                    </tr>
                @endif
                @if($order->discount > 0)
                    <tr>
                        <td style="font-size: 0.85rem; color: #666; padding: 0.2rem 0; text-transform: uppercase;">Discount{{ $order->discount_type === 'percentage' && $order->discount_value ? ' ('.(float)$order->discount_value.'%)' : '' }}:
                        </td>
                        <td style="font-size: 0.85rem; color: #333; text-align: right; font-weight: 500;">
                            {{ \App\Libraries\AppLibrary::currencyAmountFormat($order->discount) }}
                        </td>
                    </tr>
                @endif
                @if($order->round_off)
                    <tr>
                        <td style="font-size: 0.85rem; color: #666; padding: 0.2rem 0; text-transform: uppercase;">Round-off:
                        </td>
                        <td style="font-size: 0.85rem; color: #333; text-align: right; font-weight: 500;">
                            {{ \App\Libraries\AppLibrary::currencyAmountFormat($order->round_off) }}
                        </td>
                    </tr>
                @endif
                <tr>
                    <td
                        style="font-size: 0.9rem; color: #333; padding: 0.5rem 0; font-weight: bold; text-transform: uppercase;">
                        Total:</td>
                    <td style="font-size: 0.9rem; color: #333; text-align: right; font-weight: bold;">
                        {{ \App\Libraries\AppLibrary::currencyAmountFormat($order->total) }}
                    </td>
                </tr>
            </tbody>
        </table>

        <div style="text-align: center; border-top: 1px dashed #ccc; padding-top: 1rem; margin-top: 1rem;">
            <p style="font-size: 0.8rem; color: #666; margin: 0 0 0.5rem 0;">Thank You</p>
            <p style="font-size: 0.8rem; color: #666; margin: 0;">Please Come Again</p>

            <div style="margin-top: 2rem; text-align: right;">
                <span style="font-size: 0.6rem; color: #999; display: block;">Powered by</span>
                <span
                    style="font-size: 0.8rem; color: #333;">{{ $order->branch ? $order->branch->name : ($company['company_name'] ?? '') }}</span>
            </div>
        </div>

    </div>
</body>

</html>