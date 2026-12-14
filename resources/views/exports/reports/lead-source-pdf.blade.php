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
            font-size: 12px;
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
            font-size: 11px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }

        th {
            background-color: #4CAF50;
            color: white;
            padding: 10px;
            text-align: left;
            font-weight: bold;
            border: 1px solid #ddd;
        }

        td {
            padding: 8px 10px;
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

        .badge {
            padding: 4px 10px;
            border-radius: 3px;
            font-size: 11px;
            font-weight: bold;
            display: inline-block;
        }

        .badge-success {
            background-color: #28a745;
            color: white;
        }

        .badge-warning {
            background-color: #ffc107;
            color: #333;
        }

        .badge-danger {
            background-color: #dc3545;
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
        Total Records: {{ $data->count() }}
    </div>

    <table>
        <thead>
            <tr>
                <th>Source Platform</th>
                <th class="text-center">Total Leads</th>
                <th class="text-center">Conversions</th>
                <th class="text-center">Pending</th>
                <th class="text-center">Conversion Rate</th>
                <th>Performance</th>
            </tr>
        </thead>
        <tbody>
            @forelse($data as $source)
                <tr>
                    <td><strong>{{ ucfirst($source->source_platform ?? 'Unknown') }}</strong></td>
                    <td class="text-center">{{ $source->total_leads }}</td>
                    <td class="text-center">
                        <span class="badge badge-success">{{ $source->conversions }}</span>
                    </td>
                    <td class="text-center">{{ $source->total_leads - $source->conversions }}</td>
                    <td class="text-center"><strong>{{ $source->conversion_rate }}%</strong></td>
                    <td>
                        @php
                            $performanceClass = $source->conversion_rate >= 20 ? 'success' : ($source->conversion_rate >= 10 ? 'warning' : 'danger');
                            $performanceText = $source->conversion_rate >= 20 ? 'Excellent' : ($source->conversion_rate >= 10 ? 'Good' : 'Needs Improvement');
                        @endphp
                        <span class="badge badge-{{ $performanceClass }}">{{ $performanceText }}</span>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center">No data found for the selected period</td>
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