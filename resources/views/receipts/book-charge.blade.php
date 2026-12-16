<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Payment Receipt {{ $charge->payment->receipt_number }}</title>
    <style>
        body { color: #172033; font-family: DejaVu Sans, sans-serif; font-size: 12px; margin: 0; }
        .receipt { margin: 0 auto; max-width: 720px; padding: 36px; }
        .brand { color: #2563eb; font-size: 24px; font-weight: bold; letter-spacing: .02em; }
        .heading { border-bottom: 2px solid #e2e8f0; margin-bottom: 24px; padding-bottom: 18px; }
        .muted { color: #64748b; }
        .paid { background: #dcfce7; border-radius: 999px; color: #166534; display: inline-block; font-weight: bold; padding: 7px 12px; }
        table { border-collapse: collapse; margin: 18px 0; width: 100%; }
        th, td { border-bottom: 1px solid #e2e8f0; padding: 11px 8px; text-align: left; vertical-align: top; }
        th { color: #64748b; font-size: 10px; text-transform: uppercase; }
        .amount { color: #0f172a; font-size: 20px; font-weight: bold; }
        .actions { margin: 24px 0; }
        .actions a, .actions button { background: #2563eb; border: 0; border-radius: 6px; color: white; cursor: pointer; margin-right: 8px; padding: 10px 14px; text-decoration: none; }
        @media print { .actions { display: none; } .receipt { padding: 0; } }
    </style>
</head>
<body>
    <main class="receipt">
        <header class="heading">
            <div class="brand">ShelfFlow</div>
            <p class="muted">Library Management System</p>
            <h1>Payment Receipt</h1>
            <span class="paid">PAYMENT RECEIVED</span>
        </header>

        @unless ($isPdf)
            <div class="actions">
                <button type="button" onclick="window.print()">Print Receipt</button>
                @php
                    $downloadRoute = auth()->user()->isAdmin()
                        ? 'admin.charges.receipt.download'
                        : 'borrower.charges.receipt.download';
                @endphp
                <a href="{{ route($downloadRoute, $charge) }}">Download PDF</a>
            </div>
        @endunless

        <table>
            <tbody>
                <tr>
                    <th>Receipt number</th>
                    <td>{{ $charge->payment->receipt_number }}</td>
                </tr>
                <tr>
                    <th>Receipt date</th>
                    <td>{{ $charge->payment->paid_at->timezone('Asia/Manila')->format('M d, Y h:i A') }}</td>
                </tr>
                <tr>
                    <th>Borrower</th>
                    <td>{{ $charge->user?->name ?? $charge->borrowing?->borrower_name ?? 'Former borrower' }}</td>
                </tr>
                <tr>
                    <th>Book</th>
                    <td>{{ $charge->book->title }} ({{ $charge->book->isbn }})</td>
                </tr>
                <tr>
                    <th>Charge</th>
                    <td>{{ ucfirst($charge->charge_type) }} — {{ $charge->reason }}</td>
                </tr>
                <tr>
                    <th>Transaction reference</th>
                    <td>{{ $charge->payment->payment_reference ?: '—' }}</td>
                </tr>
            </tbody>
        </table>

        <p class="muted">Amount paid</p>
        <p class="amount">₱{{ number_format((float) $charge->payment->amount, 2) }}</p>
        <p class="muted">This receipt confirms that the payment shown above has been received.</p>
    </main>
</body>
</html>
