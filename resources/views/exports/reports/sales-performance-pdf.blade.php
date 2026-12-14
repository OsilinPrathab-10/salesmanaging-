<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>{{ $title }} - {{ now()->format('Y-m-d') }}</title>
    <style>
        @media print {
            @page {
                size: landscape;
                margin: 1cm;
            }
        }

        body {
            font-family: Arial, sans-serif;
            font-size: 11px;
            margin: 0;
            padding: 20px;
        }

        h1 {
            text-align: center;
            color: #333;
            margin-bottom: 10px;
            font-size: 20px;
        }

        .export-info {
            text-align: center;
            color: #666;
            margin-bottom: 20px;
            font-size: 10px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }

        th {
            background-color: #4CAF50;
            color: white;
            padding: 8px;
            text-align: left;
            font-weight: bold;
            border: 1px solid #ddd;
            font-size: 11px;
        }

        td {
            padding: 6px 8px;
            border: 1px solid #ddd;
        }

        tr:nth-child(even) {
            background-color: #f9f9f9;
        }

        .text-center {
            text-align: center;
        }

        .text-right {
            text-align: right;
        }

        .rank {
            font-size: 16px;
            font-weight: bold;
        }

        .badge {
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 10px;
            font-weight: bold;
            display: inline-block;
        }

        .badge-info {
            background-color: #17a2b8;
            color: white;
        }

        .badge-success {
            background-color: #28a745;
            color: white;
        }
    </style>
</head>

<body>
    <h1>{{ $title }}</h1>
    <div class="export-info">
        Report Period: {{ \Carbon\Carbon::parse($dateFrom)->format('d M Y') }} to
        {{ \Carbon\Carbon::parse($dateTo)->format('d M Y') }} |
        Generated on: {{ now()->format('d M Y, h:i A') }} |
        Total Sales Executives: {{ $data->count() }}
    </div>

    <table>
        <thead>
            <tr>
                <th class="text-center">Rank</th>
                <th>Sales Executive</th>
                <th>Role</th>
                <th class="text-center">Total Leads</th>
                <th class="text-center">Conversions</th>
                <th class="text-center">Conv. Rate</th>
                <th class="text-right">Revenue (₹)</th>
                <th class="text-center">Score</th>
            </tr>
        </thead>
        <tbody>
            @forelse($data as $index => $performer)
                @php
                    $rank = $index + 1;
                    $rankBadge = $rank === 1 ? '🥇' : ($rank === 2 ? '🥈' : ($rank === 3 ? '🥉' : $rank));
                @endphp
                <tr style="{{ $rank <= 3 ? 'background-color: #fffacd;' : '' }}">
                    <td class="text-center rank">{{ $rankBadge }}</td>
                    <td><strong>{{ $performer->user }}</strong></td>
                    <td><span class="badge badge-info">{{ $performer->role }}</span></td>
                    <td class="text-center">{{ $performer->total_leads }}</td>
                    <td class="text-center">
                        <span class="badge badge-success">{{ $performer->conversions }}</span>
                    </td>
                    <td class="text-center"><strong>{{ $performer->conversion_rate }}%</strong></td>
                    <td class="text-right">{{ number_format($performer->revenue, 2) }}</td>
                    <td class="text-center"><strong>{{ $performer->score }}</strong></td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="text-center">No data found for the selected period</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <script>
        // Auto-print on load
        window.onload = function () {
            window.print();
        };
    </script>
</body>

</html>