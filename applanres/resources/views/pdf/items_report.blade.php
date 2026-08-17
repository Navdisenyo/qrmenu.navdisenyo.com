<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Urbanist:ital,wght@0,100..900;1,100..900&display=swap"
        rel="stylesheet">
    <title>Online Orders</title>
    <style>
        body {
            font-family: "Urbanist", sans-serif;
            color: #1F1F39;
        }

        .container {
            width: 100%;
            height: 100vh;
            margin: auto;
            position: relative;

        }

        .report {
            width: 100%;
            text-align: center;
        }
        img {
            margin: 0px 0px 8px 0px;
            font-size: 16px;
            font-weight: 600;
        }

        p {
            margin: 0px 0px 16px 0px;
        }
        th,
        td {
            border-collapse: collapse;
            border: 1px solid #EFF0F6;
            padding: 12px 11px;
            text-align: left;
            font-size: 12px;
            font-weight: 400;
        }

        table {
            border-radius: 8px;
            outline: 1px solid #EFF0F6;
            outline-offset: -1px;
            overflow: hidden;
            width: 100%;
            border-collapse: collapse;
        }

        th {
            background-color: #F8FBFB;
        }

        th:first-child {
            text-wrap: nowrap;
        }

        tbody {
            color: #6E7191;
        }

        .date,
        .time {
            text-wrap: nowrap;
        }

        .total {
            color: #1F1F39;
        }

        .footer {
            position: absolute;
            width: 100%;
            text-align: center;
            font-size: 12px;
            font-weight: 400;
            bottom: 20px;
        }
    </style>
</head>

<body>
    @php 
         $totalQty = 0;
         $totalBasic = 0;
         $totalGstAmount = 0;
         $totalDiscount = 0;
         $totalAmount = 0;
    @endphp 
    <div class="container">
        <div class="report">
            <p style="margin: 0px 0px 8px 0px;font-size: 16px;font-weight: bold">{{ App\Libraries\AppLibrary::textShortener($company['company_name'], 60) }}</p>
            <p>{{ App\Libraries\AppLibrary::textShortener($company['company_address'],60) }}</p>
            <p  style="color: #ff006b;margin: 0px 0px 8px 0px;font-size: 16px;font-weight: bold;">{{ trans('all.label.items_report', [], 'en') }}</p>
            <table>
                <thead>
                    <tr>
                        <th>{{ trans('all.label.name', [], 'en') }}</th>
                        <th>{{ trans('all.label.item_category_id', [], 'en') }}</th>
                        <th>{{ trans('all.label.quantity', [], 'en') }}</th>
                        <th>Basic</th>
                        <th>GST%</th>
                        <th>GST Amount</th>
                        <th>Discount</th>
                        <th>{{ trans('all.label.total', [], 'en') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($items as $item)
                        @php
                            $qty = $item->total_quantity ?? 0;
                            $basic = $item->total_price ?? 0;
                            $gstRate = optional($item->tax)->tax_rate ?? 0;
                            $gstAmount = $item->total_tax_amount ?? 0;
                            $discount = $item->total_discount ?? 0;
                            $amount = $basic + $gstAmount - $discount;

                            $totalQty += $qty;
                            $totalBasic += $basic;
                            $totalGstAmount += $gstAmount;
                            $totalDiscount += $discount;
                            $totalAmount += $amount;
                        @endphp
                        <tr>
                            <td>{{$item->name}}</td>
                            <td>{{ optional($item->category)->name }}</td>
                            <td>{{ $qty }}</td>
                            <td>{{ App\Libraries\AppLibrary::flatAmountFormat($basic) }}</td>
                            <td>{{ $gstRate }}</td>
                            <td>{{ App\Libraries\AppLibrary::flatAmountFormat($gstAmount) }}</td>
                            <td>{{ App\Libraries\AppLibrary::flatAmountFormat($discount) }}</td>
                            <td>{{ App\Libraries\AppLibrary::flatAmountFormat($amount) }}</td>
                        </tr>
                    @endforeach
                    <tr class="total">
                        <td colspan="2">{{ trans('all.label.total', [], 'en') }}</td>
                        <td>{{ $totalQty }}</td>
                        <td>{{ App\Libraries\AppLibrary::flatAmountFormat($totalBasic) }}</td>
                        <td></td>
                        <td>{{ App\Libraries\AppLibrary::flatAmountFormat($totalGstAmount) }}</td>
                        <td>{{ App\Libraries\AppLibrary::flatAmountFormat($totalDiscount) }}</td>
                        <td>{{ App\Libraries\AppLibrary::flatAmountFormat($totalAmount) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div class="footer">
            {{ $copyright }}
        </div>
    </div>
</body>

</html>