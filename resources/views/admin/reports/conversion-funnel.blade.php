@extends('layouts.master')

@section('main_content')
    <div class="container-fluid">
        <div class="page-title">
            <div class="row">
                <div class="col-6">
                    <h3>Conversion Funnel</h3>
                </div>
                <div class="col-6">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}"><i data-feather="home"></i></a>
                        </li>
                        <li class="breadcrumb-item">Reports</li>
                        <li class="breadcrumb-item active">Conversion Funnel</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <div class="container-fluid">
        <div class="card">
            <div class="card-header pb-0">
                <div class="d-flex justify-content-between">
                    <h5>Lead Conversion Funnel Analysis</h5>
                    <div>
                        <button class="btn btn-success btn-sm" onclick="exportReport('excel')"><i
                                class="fa fa-file-excel"></i> Excel</button>
                        <button class="btn btn-danger btn-sm" onclick="exportReport('pdf')"><i class="fa fa-file-pdf"></i>
                            PDF</button>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-4"><input type="date" class="form-control" id="date-from"
                            value="{{ now()->subDays(30)->format('Y-m-d') }}"></div>
                    <div class="col-md-4"><input type="date" class="form-control" id="date-to"
                            value="{{ now()->format('Y-m-d') }}"></div>
                    <div class="col-md-4"><button class="btn btn-primary w-100" onclick="loadReport()"><i
                                class="fa fa-search"></i> Generate</button></div>
                </div>
                <div class="row mb-4">
                    <div class="col-12"><canvas id="funnelChart" height="80"></canvas></div>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Stage</th>
                                <th>Count</th>
                                <th>Drop-off</th>
                                <th>Drop-off Rate</th>
                                <th>Funnel Visual</th>
                            </tr>
                        </thead>
                        <tbody id="report-tbody">
                            <tr>
                                <td colspan="5" class="text-center py-4"><span class="spinner-border"></span> Loading...
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
        <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
        <script>
            let funnelChart;
            $(document).ready(function () { loadReport(); });

            function loadReport() {
                $.ajax({
                    url: '{{ route("admin.reports.conversion-funnel") }}',
                    data: { date_from: $('#date-from').val(), date_to: $('#date-to').val() },
                    success: function (r) {
                        if (r.success) {
                            renderTable(r.data);
                            renderChart(r.data);
                        }
                    }
                });
            }

            function renderTable(data) {
                let html = '';
                let maxCount = Math.max(...data.map(d => d.count));
                data.forEach(function (s) {
                    const width = maxCount > 0 ? (s.count / maxCount) * 100 : 0;
                    html += `<tr>
                    <td><strong>${s.label}</strong></td>
                    <td>${s.count}</td>
                    <td>${s.dropoff}</td>
                    <td><span class="badge badge-${s.dropoff_rate > 50 ? 'danger' : s.dropoff_rate > 25 ? 'warning' : 'success'}">${s.dropoff_rate}%</span></td>
                    <td><div class="progress" style="height: 25px;"><div class="progress-bar bg-primary" style="width: ${width}%">${s.count}</div></div></td>
                </tr>`;
                });
                $('#report-tbody').html(html || '<tr><td colspan="5" class="text-center">No data</td></tr>');
            }

            function renderChart(data) {
                const ctx = document.getElementById('funnelChart').getContext('2d');
                if (funnelChart) funnelChart.destroy();
                funnelChart = new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: data.map(d => d.label),
                        datasets: [{
                            label: 'Leads in Stage',
                            data: data.map(d => d.count),
                            fill: true,
                            backgroundColor: 'rgba(54, 162, 235, 0.2)',
                            borderColor: 'rgba(54, 162, 235, 1)',
                            tension: 0.4
                        }]
                    },
                    options: { responsive: true, scales: { y: { beginAtZero: true } } }
                });
            }

            function exportReport(format) {
                const url = format === 'excel' ? '{{ route("admin.reports.export.excel") }}' : '{{ route("admin.reports.export.pdf") }}';
                const params = new URLSearchParams({
                    type: 'conversion-funnel',
                    date_from: $('#date-from').val(),
                    date_to: $('#date-to').val()
                });
                window.location.href = `${url}?${params.toString()}`;
            }
        </script>
    @endpush
@endsection