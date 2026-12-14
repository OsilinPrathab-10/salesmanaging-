@extends('layouts.master')

@section('main_content')
    <div class="container-fluid">
        <div class="page-title">
            <div class="row">
                <div class="col-6">
                    <h3>User-wise Status Report</h3>
                </div>
                <div class="col-6">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}"><i data-feather="home"></i></a></li>
                        <li class="breadcrumb-item">Reports</li>
                        <li class="breadcrumb-item active">User Status Wise</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    {{-- Scoped styles --}}
    <style>
        /* ── Main header row ── */
        #user-status-table thead tr:first-child th {
            background: linear-gradient(135deg, #3d2c8d 0%, #7366ff 100%);
            color: #fff;
            font-size: 0.85rem;
            letter-spacing: 0.04em;
            border-color: rgba(255,255,255,0.15) !important;
        }
        #user-status-table thead tr:first-child th.total-header {
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
        }

        /* ── Status-name sub-header row ── */
        #user-status-table thead tr.status-headers th {
            font-size: 0.78rem;
            font-weight: 700;
            padding: 6px 10px;
            color: #fff;
            border-color: rgba(255,255,255,0.2) !important;
            white-space: nowrap;
        }

        /* ── Body ── */
        #user-status-table tbody tr:hover { background: rgba(115,102,255,0.04); }
        #user-status-table tbody td { vertical-align: middle; }

        /* Count badges */
        .status-count-badge {
            display: inline-block;
            min-width: 2.2rem;
            padding: 3px 9px;
            border-radius: 50px;
            font-size: 0.82rem;
            font-weight: 700;
            color: #fff;
            text-shadow: 0 1px 2px rgba(0,0,0,0.25);
        }
        .status-count-zero { color: #adb5bd; font-weight: 500; }

        /* Per-row Total cell */
        .total-cell {
            background: linear-gradient(135deg, #16213e 0%, #1a1a2e 100%);
            color: #fff !important;
            font-weight: 800;
            font-size: 0.95rem;
        }

        /* ── Totals footer row ── */
        #user-status-table tbody tr.totals-row { background: #1e1e2e !important; }
        #user-status-table tbody tr.totals-row td {
            color: #fff;
            font-weight: 700;
            font-size: 0.85rem;
            border-color: rgba(255,255,255,0.1) !important;
        }
        #user-status-table tbody tr.totals-row .col-total-badge {
            display: inline-block;
            min-width: 2.2rem;
            padding: 3px 10px;
            border-radius: 50px;
            font-size: 0.85rem;
            font-weight: 800;
            color: #fff;
        }
        #user-status-table tbody tr.totals-row .grand-total-badge {
            background: linear-gradient(135deg, #f7971e, #ffd200);
            color: #1a1a2e !important;
            font-size: 1rem;
            font-weight: 900;
            padding: 4px 14px;
            border-radius: 50px;
        }
    </style>

    <div class="container-fluid">
        <div class="row">
            <div class="col-sm-12">
                <div class="card">
                    <div class="card-header pb-0">
                        <div class="d-flex justify-content-between align-items-center">
                            <h5>User Lead Status Distribution</h5>
                            <div>
                                <button class="btn btn-success btn-sm" onclick="exportReport('excel')">
                                    <i class="fa fa-file-excel"></i> Export Excel
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        {{-- Date Range Filter --}}
                        <div class="row mb-4">
                            <div class="col-md-4">
                                <label>From Date</label>
                                <input type="date" class="form-control" id="date-from"
                                    value="{{ now()->subDays(30)->format('Y-m-d') }}">
                            </div>
                            <div class="col-md-4">
                                <label>To Date</label>
                                <input type="date" class="form-control" id="date-to"
                                    value="{{ now()->format('Y-m-d') }}">
                            </div>
                            <div class="col-md-4">
                                <label>&nbsp;</label>
                                <button class="btn btn-primary w-100" onclick="loadReport()">
                                    <i class="fa fa-search"></i> Generate Report
                                </button>
                            </div>
                        </div>

                        {{-- Status Distribution Table --}}
                        <div class="table-responsive">
                            <table class="table table-bordered text-center" id="user-status-table">
                                <thead>
                                    <tr>
                                        <th rowspan="2" class="align-middle" style="min-width:160px;">User</th>
                                        <th colspan="{{ $statuses->count() }}" class="text-center">Lead Statuses</th>
                                        <th rowspan="2" class="align-middle total-header" style="min-width:80px;">Total</th>
                                    </tr>
                                    <tr class="status-headers">
                                        @foreach($statuses as $status)
                                            <th style="background-color: {{ $status->color ?? '#7366ff' }};">
                                                {{ $status->name }}
                                            </th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody id="report-tbody">
                                    <tr>
                                        <td colspan="{{ $statuses->count() + 2 }}" class="text-center py-4">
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
        <script>
            // PHP → JS color map: status_id → hex color
            const statusColors = {
                @foreach($statuses as $status)
                    {{ $status->id }}: '{{ $status->color ?? '#7366ff' }}',
                @endforeach
            };

            $(document).ready(function () {
                loadReport();
            });

            function loadReport() {
                const colspan = {{ $statuses->count() + 2 }};
                const tbody = $('#report-tbody');
                tbody.html(`<tr><td colspan="${colspan}" class="text-center py-4"><span class="spinner-border"></span> Loading...</td></tr>`);

                $.ajax({
                    url: '{{ route("admin.reports.user-status") }}',
                    method: 'GET',
                    data: {
                        date_from: $('#date-from').val(),
                        date_to: $('#date-to').val()
                    },
                    success: function (response) {
                        if (response.success) {
                            renderTable(response.data, response.statuses);
                        }
                    },
                    error: function () {
                        tbody.html(`<tr><td colspan="${colspan}" class="text-center text-danger">Error loading report</td></tr>`);
                    }
                });
            }

            function renderTable(data, statuses) {
                let html = '';

                if (data.length === 0) {
                    html = `<tr><td colspan="${statuses.length + 2}" class="text-center py-3 text-muted">No data available for the selected period</td></tr>`;
                } else {
                    // ── Data rows ──
                    data.forEach(function (user) {
                        html += `<tr>
                            <td class="text-start">
                                <strong>${user.user}</strong><br>
                                <small class="text-muted">${user.role}</small>
                            </td>`;

                        statuses.forEach(function (status) {
                            const count = user['status_' + status.id] || 0;
                            const color = statusColors[status.id] || '#7366ff';
                            if (count > 0) {
                                html += `<td><span class="status-count-badge" style="background-color:${color};">${count}</span></td>`;
                            } else {
                                html += `<td><span class="status-count-zero">—</span></td>`;
                            }
                        });

                        html += `<td class="total-cell"><strong>${user.total}</strong></td></tr>`;
                    });

                    // ── Totals footer row ──
                    let grandTotal = 0;
                    let totalsHtml = `<tr class="totals-row">
                        <td class="text-start" style="font-size:0.88rem;letter-spacing:0.05em;">TOTAL</td>`;

                    statuses.forEach(function (status) {
                        const colTotal = data.reduce((sum, u) => sum + (u['status_' + status.id] || 0), 0);
                        const color    = statusColors[status.id] || '#7366ff';
                        totalsHtml += `<td><span class="col-total-badge" style="background-color:${color};">${colTotal}</span></td>`;
                        grandTotal += colTotal;
                    });

                    totalsHtml += `<td><span class="grand-total-badge">${grandTotal}</span></td></tr>`;
                    html += totalsHtml;
                }

                $('#report-tbody').html(html);
            }

            function exportReport(format) {
                if (format === 'excel') {
                    const params = new URLSearchParams({
                        type: 'user-status',
                        date_from: $('#date-from').val(),
                        date_to: $('#date-to').val()
                    });
                    window.location.href = `{{ route("admin.reports.export.excel") }}?${params.toString()}`;
                }
            }
        </script>
    @endpush
@endsection