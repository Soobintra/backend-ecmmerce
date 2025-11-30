<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Receipt - {{ $order->order_code }}</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            color: #333;
            font-size: 14px;
            margin: 25px;
        }
        h1, h2, h3 {
            margin: 0;
            color: #2b6cb0;
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #2b6cb0;
            padding-bottom: 10px;
            margin-bottom: 20px;
        }
        .info {
            margin-bottom: 15px;
        }
        .info p {
            margin: 3px 0;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        th, td {
            border: 1px solid #ccc;
            padding: 8px;
        }
        th {
            background-color: #f7fafc;
        }
        .totals {
            margin-top: 20px;
            text-align: right;
        }
        .totals p {
            margin: 5px 0;
        }
        .grand {
            font-size: 18px;
            font-weight: bold;
            color: #2b6cb0;
        }
        .footer {
            text-align: center;
            margin-top: 40px;
            font-size: 12px;
            color: #777;
        }
    </style>
</head>
<body>

    <div class="header">
        <h1>Order Receipt</h1>
        <p>Order Code: <strong>{{ $order->order_code }}</strong></p>
    </div>

    <div class="info">
        <p><strong>Customer:</strong> {{ $user->name }}</p>
        <p><strong>Email:</strong> {{ $user->email }}</p>
        <p><strong>Address:</strong> {{ $order->delivery_address ?? 'N/A' }}</p>
        <p><strong>Contact Phone:</strong> {{ $order->contact_phone ?? 'N/A' }}</p>
        <p><strong>Date:</strong> {{ $order->created_at->format('d M Y, h:i A') }}</p>
    </div>

    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Product</th>
                <th>Qty</th>
                <th>Price ($)</th>
                <th>Subtotal ($)</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($order->items as $index => $item)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $item->product->name ?? 'N/A' }}</td>
                    <td>{{ $item->quantity }}</td>
                    <td>{{ number_format($item->price, 2) }}</td>
                    <td>{{ number_format($item->subtotal, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="totals">
        <p><strong>Total:</strong> ${{ number_format($order->total, 2) }}</p>
        <p><strong>Delivery Fee:</strong> ${{ number_format($order->delivery_fee, 2) }}</p>
        <p class="grand">Grand Total: ${{ number_format($order->grand_total, 2) }}</p>
        <p><strong>Payment Method:</strong> {{ ucfirst($order->payment_method) }}</p>
        <p><strong>Status:</strong> {{ ucfirst($order->status) }}</p>
    </div>

    <div class="footer">
        <p>Thank you for shopping with us ❤️</p>
        <p>This receipt was generated on {{ now()->format('d M Y, h:i A') }}</p>
    </div>

</body>
</html>
