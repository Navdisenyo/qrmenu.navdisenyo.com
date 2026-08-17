<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Online Sales Report</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; margin: 0; padding: 0; }
        .header { text-align: center; margin-bottom: 20px; }
        .header img { max-width: 150px; }
        .header h2 { margin: 5px 0; font-size: 18px; }
        .header p { margin: 2px 0; font-size: 12px; color: #555; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; font-size: 11px; }
        th { background-color: #f4f4f4; font-weight: bold; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .summary-box { width: 300px; float: right; border: 1px solid #ddd; padding: 10px; background-color: #f9f9f9; }
        .summary-row { display: block; margin-bottom: 5px; font-weight: bold; }
        .summary-row span { float: right; }
        .clearfix::after { content: ""; clear: both; display: table; }
    </style>
</head>
<body>

<div class="header">
    @if($theme_logo)
        <img src="{{ $theme_logo }}" alt="Logo">
    @endif
    <h2>{{ $company->company_name }}</h2>
    <p>{{ $company->company_address }}</p>
    <p>Email: {{ $company->company_email }} | Phone: {{ $company->company_phone }}</p>
    <h3 style="margin-top: 15px; border-bottom: 1px solid #ccc; display: inline-block; padding-bottom: 5px;">Online Sales Report</h3>
</div>

<table>
    <thead>
        <tr>
            <th width="5%">#</th>
            <th>Invoice No</th>
            <th>Invoice Date</th>
            <th>Online Partner</th>
            <th>Order No</th>
            <th class="text-right">Bill Amount</th>
        </tr>
    </thead>
    <tbody>
        @forelse($orders as $index => $order)
            <tr>
                <td>{{ $index + 1 }}</td>
                <td>{{ $order->order_serial_no }}</td>
                <td>{{ \App\Libraries\AppLibrary::datetime($order->created_at) }}</td>
                <td>{{ strtoupper($order->delivery_provider) }}</td>
                <td>{{ $order->order_serial_no }}</td>
                <td class="text-right">{{ \App\Libraries\AppLibrary::flatAmountFormat($order->total) }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="6" class="text-center">No Data Found</td>
            </tr>
        @endforelse
    </tbody>
</table>

<div class="clearfix">
    <div class="summary-box">
        <h4 style="margin-top:0; border-bottom: 1px solid #ccc; padding-bottom:5px;">Partner Sale Summary</h4>
        <div class="summary-row">ZOMATO <span>{{ \App\Libraries\AppLibrary::flatAmountFormat($overview['zomato'] ?? 0) }}</span></div>
        <div class="summary-row">SWIGGY <span>{{ \App\Libraries\AppLibrary::flatAmountFormat($overview['swiggy'] ?? 0) }}</span></div>
        <div class="summary-row" style="margin-top: 10px; border-top: 1px solid #ccc; padding-top: 5px;">
            Total <span>{{ \App\Libraries\AppLibrary::flatAmountFormat($overview['total'] ?? 0) }}</span>
        </div>
    </div>
</div>

<p style="text-align: center; margin-top: 30px; font-size: 10px; color: #888;">{{ $copyright }}</p>

</body>
</html>
