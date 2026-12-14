<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Leads Export - {{ now()->format('Y-m-d') }}</title>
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
            font-size: 18px;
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
        }

        td {
            padding: 6px 8px;
            border: 1px solid #ddd;
        }

        tr:nth-child(even) {
            background-color: #f9f9f9;
        }

        tr:hover {
            background-color: #f5f5f5;
        }

        .text-center {
            text-align: center;
        }

        .badge {
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 10px;
            font-weight: bold;
        }

        .badge-high {
            background-color: #ff4444;
            color: white;
        }

        .badge-medium {
            background-color: #ffbb33;
            color: white;
        }

        .badge-low {
            background-color: #00C851;
            color: white;
        }
    </style>
</head>

<body>
    <h1>Leads Export Report</h1>
    <div class="export-info">
        Generated on: {{ now()->format('d M Y, h:i A') }} | Total Records: {{ $leads->count() }}
    </div>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Phone</th>
                <th>Email</th>
                <th>Source</th>
                <th>Product</th>
                <th>Status</th>
                <th>Priority</th>
                <th>Assigned To</th>
                <th>City</th>
                <th>Created</th>
            </tr>
        </thead>
        <tbody>
            @forelse($leads as $lead)
                <tr>
                    <td class="text-center">{{ $lead->id }}</td>
                    <td>{{ $lead->full_name }}</td>
                    <td>{{ $lead->phone }}</td>
                    <td>{{ $lead->email ?? 'N/A' }}</td>
                    <td>{{ ucfirst($lead->source_platform ?? 'N/A') }}</td>
                    <td>{{ $lead->product->name ?? $lead->interested_product ?? 'N/A' }}</td>
                    <td>{{ $lead->status->name ?? 'Unknown' }}</td>
                    <td class="text-center">
                        <span class="badge badge-{{ $lead->priority ?? 'medium' }}">
                            {{ ucfirst($lead->priority ?? 'medium') }}
                        </span>
                    </td>
                    <td>{{ $lead->assignedUser->name ?? 'Unassigned' }}</td>
                    <td>{{ $lead->city ?? 'N/A' }}</td>
                    <td>{{ $lead->created_at->format('d M Y') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="11" class="text-center">No leads found</td>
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