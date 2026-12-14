@extends('layouts.master')

@section('main_content')
    <div class="container-fluid">
        <div class="page-title">
            <div class="row">
                <div class="col-6">
                    <h3>Lead Source Performance</h3>
                </div>
                <div class="col-6">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}"><i data-feather="home"></i></a>
                        </li>
                        <li class="breadcrumb-item">Reports</li>
                        <li class="breadcrumb-item active">Lead Source</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <div class="container-fluid">
        <div class="row">
            <div class="col-sm-12">
                <div class="card">
                    <div class="card-header pb-0">
                        <div class="d-flex justify-content-between align-items-center">
                            <h5>Lead Source Performance Analysis</h5>
                            <div>
                                <button class="btn btn-success btn-sm" onclick="exportReport('excel')">
                                    <i class="fa fa-file-excel"></i> Export Excel
                                </button>
                                <button class="btn btn-danger btn-sm" onclick="exportReport('pdf')">
                                    <i class="fa fa-file-pdf"></i> Export PDF
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        <!-- Date Range Filter -->
                        <div class="row mb-4">
                            <div class="col-md-4">
                                <label>From Date</label>
                                <input type="date" class="form-control" id="date-from"
                                    value="{{ now()->subDays(30)->format('Y-m-d') }}">
                            </div>
                            <div class="col-md-4">
                                <label>To Date</label>
                                <input type="date" class="form-control" id="date-to" value="{{ now()->format('Y-m-d') }}">
                            </div>
                            <div class="col-md-4">
                                <label>&nbsp;</label>
                                <button class="btn btn-primary w-100" onclick="loadReport()">
                                    <i class="fa fa-search"></i> Generate Report
                                </button>
                            </div>
                        </div>

                        <!-- Chart -->
                        <div class="row mb-4">
                            <div class="col-12">
                                <canvas id="sourceChart" height="80"></canvas>
                            </div>
                        </div>

                        <!-- Data Table -->
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Lead Source</th>
                                        <th>Total Leads</th>
                                        <th>Conversions</th>
                                        <th>Others</th>
                                        <th>Conversion Rate</th>
                                        <th>Performance</th>
                                    </tr>
                                </thead>
                                <tbody id="report-tbody">
                                    <tr>
                                        <td colspan="6" class="text-center py-4">
                                            <span class="spinner-border"></span> Loading...
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
        <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
        <script>
            let sourceChart;

            $(document).ready(function () {
                loadReport();
            });

            function loadReport() {
                $.ajax({
                    url: '{{ route("admin.reports.lead-source") }}',
                    method: 'GET',
                    data: {
                        date_from: $('#date-from').val(),
                        date_to: $('#date-to').val()
                    },
                    success: function (response) {
                        if (response.success) {
                            renderTable(response.data);
                            renderChart(response.data);
                        }
                    },
                    error: function () {
                        $('#report-tbody').html('<tr><td colspan="6" class="text-center text-danger">Error loading report</td></tr>');
                    }
                });
            }

            function renderTable(data) {
                let html = '';
                if (data.length === 0) {
                    html = '<tr><td colspan="6" class="text-center">No data available</td></tr>';
                } else {
                    data.forEach(function (item) {
                        const performanceClass = item.conversion_rate >= 20 ? 'success' : item.conversion_rate >= 10 ? 'warning' : 'danger';

                        html += `<tr>
                                    <td><strong>${item.source}</strong></td>
                                    <td>${item.total_leads}</td>
                                    <td><span class="badge badge-success">${item.conversions}</span></td>
                                    <td>${item.pending}</td>
                                    <td><strong>${item.conversion_rate}%</strong></td>
                                    <td>
                                        <div class="progress" style="height: 20px;">
                                            <div class="progress-bar bg-${performanceClass}" role="progressbar" 
                                                 style="width: ${item.conversion_rate}%" 
                                                 aria-valuenow="${item.conversion_rate}" aria-valuemin="0" aria-valuemax="100">
                                                ${item.conversion_rate}%
                                            </div>
                                        </div>
                                    </td>
                                </tr>`;
                    });
                }
                $('#report-tbody').html(html);
            }

            function renderChart(data) {
                const ctx = document.getElementById('sourceChart').getContext('2d');

                if (sourceChart) {
                    sourceChart.destroy();
                }

                sourceChart = new Chart(ctx, {
                    type: 'bar',
                    data: {
                        labels: data.map(d => d.source),
                        datasets: [
                            {
                                label: 'Total Leads',
                                data: data.map(d => d.total_leads),
                                backgroundColor: 'rgba(54, 162, 235, 0.5)',
                                borderColor: 'rgba(54, 162, 235, 1)',
                                borderWidth: 1
                            },
                            {
                                label: 'Conversions',
                                data: data.map(d => d.conversions),
                                backgroundColor: 'rgba(75, 192, 192, 0.5)',
                                borderColor: 'rgba(75, 192, 192, 1)',
                                borderWidth: 1
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        scales: {
                            y: {
                                beginAtZero: true
                            }
                        }
                    }
                });
            }

            function exportReport(format) {
                const url = format === 'excel' ? '{{ route("admin.reports.export.excel") }}' : '{{ route("admin.reports.export.pdf") }}';
                const params = new URLSearchParams({
                    type: 'lead-source',
                    date_from: $('#date-from').val(),
                    date_to: $('#date-to').val()
                });

                window.location.href = `${url}?${params.toString()}`;
            }
        </script>
    @endpush
@endsection