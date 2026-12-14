@extends('layouts.master')

@section('main_content')
    <div class="container-fluid">
        <div class="page-title">
            <div class="row">
                <div class="col-6">
                    <h3>Sales Performance Ranking</h3>
                </div>
                <div class="col-6">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}"><i data-feather="home"></i></a>
                        </li>
                        <li class="breadcrumb-item">Reports</li>
                        <li class="breadcrumb-item active">Sales Performance</li>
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
                            <h5>Sales Executive Performance Ranking</h5>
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

                        <!-- Performance Leaderboard -->
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th width="5%">Rank</th>
                                        <th width="20%">Sales Executive</th>
                                        <th width="10%">Role</th>
                                        <th width="10%">Total Leads</th>
                                        <th width="10%">Conversions</th>
                                        <th width="15%">Conversion Rate</th>
                                        <th width="10%">Follow-Ups</th>
                                        <th width="10%">Avg Response (hrs)</th>
                                        <th width="10%">Call Duration</th>
                                        <th width="10%">Score</th>
                                    </tr>
                                </thead>
                                <tbody id="report-tbody">
                                    <tr>
                                        <td colspan="9" class="text-center py-4">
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

        <!-- Top Performers Cards -->
        <div class="row" id="top-performers">
            <!-- Will be populated dynamically -->
        </div>
    </div>

    @push('scripts')
        <script>
            $(document).ready(function () {
                loadReport();
            });

            function loadReport() {
                $.ajax({
                    url: '{{ route("admin.reports.sales-performance") }}',
                    method: 'GET',
                    data: {
                        date_from: $('#date-from').val(),
                        date_to: $('#date-to').val()
                    },
                    success: function (response) {
                        if (response.success) {
                            renderTable(response.data);
                            renderTopPerformers(response.data.slice(0, 3));
                        }
                    },
                    error: function () {
                        $('#report-tbody').html('<tr><td colspan="9" class="text-center text-danger">Error loading report</td></tr>');
                    }
                });
            }

            function renderTable(data) {
                let html = '';
                if (data.length === 0) {
                    html = '<tr><td colspan="9" class="text-center">No data available</td></tr>';
                } else {
                    data.forEach(function (item, index) {
                        const rank = index + 1;
                        const rankBadge = rank === 1 ? '🥇' : rank === 2 ? '🥈' : rank === 3 ? '🥉' : rank;
                        const rateClass = item.conversion_rate >= 20 ? 'success' : item.conversion_rate >= 10 ? 'warning' : 'danger';

                        html += `<tr class="${rank <= 3 ? 'table-' + (rank === 1 ? 'success' : rank === 2 ? 'info' : 'warning') : ''}">
                                    <td><h4>${rankBadge}</h4></td>
                                    <td><strong>${item.user}</strong></td>
                                    <td><span class="badge badge-info">${item.role}</span></td>
                                    <td>${item.total_leads}</td>
                                    <td><span class="badge badge-success">${item.conversions}</span></td>
                                    <td>
                                        <div class="progress" style="height: 25px;">
                                            <div class="progress-bar bg-${rateClass}" role="progressbar" 
                                                 style="width: ${Math.min(item.conversion_rate, 100)}%" 
                                                 aria-valuenow="${item.conversion_rate}" aria-valuemin="0" aria-valuemax="100">
                                                <strong>${item.conversion_rate}%</strong>
                                            </div>
                                        </div>
                                    </td>
                                    <td>${item.follow_ups}</td>
                                    <td>${item.avg_response_time}</td>
                                    <td><span class="badge badge-primary">${item.call_duration}</span></td>
                                    <td><strong>${item.score}</strong></td>
                                </tr>`;
                    });
                }
                $('#report-tbody').html(html);
            }

            function renderTopPerformers(topThree) {
                let html = '';
                const medals = ['🥇 Gold', '🥈 Silver', '🥉 Bronze'];
                const colors = ['warning', 'secondary', 'danger'];

                topThree.forEach(function (performer, index) {
                    html += `
                                <div class="col-md-4">
                                    <div class="card border-${colors[index]}">
                                        <div class="card-header bg-${colors[index]} text-white">
                                            <h5>${medals[index]} - Top Performer</h5>
                                        </div>
                                        <div class="card-body text-center">
                                            <h3>${performer.user}</h3>
                                            <p class="text-muted">${performer.role}</p>
                                            <hr>
                                            <div class="row">
                                                <div class="col-6">
                                                    <h4>${performer.conversions}</h4>
                                                    <small>Conversions</small>
                                                </div>
                                                <div class="col-6">
                                                    <h4>${performer.conversion_rate}%</h4>
                                                    <small>Conv. Rate</small>
                                                </div>
                                            </div>
                                            <hr>
                                            <p><strong>Performance Score: ${performer.score}</strong></p>
                                        </div>
                                    </div>
                                </div>
                            `;
                });

                $('#top-performers').html(html);
            }

            function exportReport(format) {
                const url = format === 'excel' ? '{{ route("admin.reports.export.excel") }}' : '{{ route("admin.reports.export.pdf") }}';
                const params = new URLSearchParams({
                    type: 'sales-performance',
                    date_from: $('#date-from').val(),
                    date_to: $('#date-to').val()
                });

                window.location.href = `${url}?${params.toString()}`;
            }
        </script>
    @endpush
@endsection