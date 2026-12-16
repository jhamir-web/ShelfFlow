<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $report['title'] }}</title>
    <style>
        body { color: #172033; font-family: DejaVu Sans, sans-serif; font-size: 9px; }
        .brand { color: #2563eb; font-size: 20px; font-weight: bold; }
        h1 { font-size: 16px; margin: 8px 0; }
        .meta { color: #64748b; line-height: 1.6; margin-bottom: 16px; }
        .summary { background: #eff6ff; border: 1px solid #bfdbfe; margin-bottom: 14px; padding: 8px 10px; }
        table { border-collapse: collapse; width: 100%; }
        th { background: #eff6ff; color: #1e3a8a; text-align: left; }
        th, td { border: 1px solid #cbd5e1; padding: 5px 6px; vertical-align: top; }
        tr:nth-child(even) td { background: #f8fafc; }
        .empty { color: #64748b; padding: 18px; text-align: center; }
    </style>
</head>
<body>
    <header>
        <div class="brand">ShelfFlow</div>
        <h1>{{ $report['title'] }}</h1>
        <div class="meta">
            Date range: {{ $report['dateRange'] }}<br>
            Generated: {{ $report['generatedAt'] }}
        </div>
    </header>

    <div class="summary">
        {{ $report['recordCount'] }} records
        @if ($report['totalAmount'] > 0)
            &nbsp; | &nbsp; Total amount: ₱{{ number_format($report['totalAmount'], 2) }}
        @endif
    </div>

    @if (count($report['rows']))
        <table>
            <thead>
                <tr>
                    @foreach ($report['headers'] as $header)
                        <th>{{ $header }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($report['rows'] as $row)
                    <tr>
                        @foreach ($row as $index => $value)
                            <td>
                                @if (stripos($report['headers'][$index] ?? '', 'amount') !== false && is_numeric($value))
                                    ₱{{ number_format((float) $value, 2) }}
                                @else
                                    {{ $value }}
                                @endif
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <div class="empty">No records matched the selected filters.</div>
    @endif
</body>
</html>
