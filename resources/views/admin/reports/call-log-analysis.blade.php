@extends('layouts.master')

@section('main_content')
<div class="container-fluid">
    <div class="page-title">
        <div class="row">
            <div class="col-6">
                <h3>Hourly Call Analysis <small class="text-muted" style="font-size:14px;">(8 AM – 9 PM)</small></h3>
            </div>
            <div class="col-6">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}"><i data-feather="home"></i></a></li>
                    <li class="breadcrumb-item">Reports</li>
                    <li class="breadcrumb-item active">Hourly Call Analysis</li>
                </ol>
            </div>
        </div>
    </div>
</div>

<style>
    /* ── Select2 theme fixes ── */
    .select2-container--default .select2-selection--single {
        height: 38px !important; border: 1px solid #ced4da !important;
        border-radius: .25rem !important; padding-top: 2px !important;
    }
    .select2-container--default .select2-selection--single .select2-selection__rendered {
        line-height: 32px !important; padding-left: 14px !important; color: #495057 !important;
    }
    .select2-container--default .select2-selection--single .select2-selection__arrow { height: 34px !important; }
    .select2-container { width: 100% !important; display: block; }

    /* ── Heatmap table ── */
    .heatmap-table th, .heatmap-table td {
        font-size: 11px; white-space: nowrap; text-align: center; padding: 4px 5px;
    }
    .heatmap-table thead th:first-child { text-align: left; min-width: 130px; }
    .heatmap-table td.user-name { text-align: left; font-weight: 600; font-size: 12px; }

    /* ── Heat cell: shows O / I split ── */
    .heat-cell {
        border-radius: 4px;
        font-size: 10px;
        font-weight: 700;
        transition: opacity .2s;
        display: block;
        line-height: 1.3;
        padding: 2px 4px;
    }
    .heat-cell .io-out { display: block; }
    .heat-cell .io-in  { display: block; opacity: .85; }

    /* Colour scale (based on total) */
    .heat-0   { background: #f8f9fa; color: #adb5bd; }
    .heat-1   { background: #d4edda; color: #155724; }
    .heat-2   { background: #a9ddb5; color: #155724; }
    .heat-3   { background: #7fcf90; color: #0d3b21; }
    .heat-4   { background: #54c17c; color: #0a2d18; }
    .heat-5   { background: #28a745; color: #fff; }
    .heat-6   { background: #1e7e34; color: #fff; }
    .heat-max { background: #145523; color: #fff; }

    /* ── Summary cards ── */
    .stat-card { border-radius: 10px; padding: 18px 20px; color:#fff; }
    .stat-card .label { font-size:12px; opacity:.85; margin-bottom:3px; }
    .stat-card .value { font-size:28px; font-weight:700; line-height:1; }

    /* ── Per-user expandable chart rows ── */
    .user-mini-chart { display:none; }
    .user-row-toggle { cursor:pointer; }
    .user-row-toggle:hover td { background:#f1f3f5; }
</style>

<div class="container-fluid">

    {{-- ── Summary Cards ── --}}
    <div class="row" id="summary-cards">
        <div class="col-xl-3 col-sm-6 mb-3">
            <div class="stat-card" style="background:linear-gradient(135deg,#007bff,#0056b3);">
                <div class="label"><i class="fa fa-phone"></i> Total Calls (Period)</div>
                <div class="value" id="sc-total">—</div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6 mb-3">
            <div class="stat-card" style="background:linear-gradient(135deg,#28a745,#1a7a30);">
                <div class="label"><i class="fa fa-phone-volume"></i> Total Outgoing</div>
                <div class="value" id="sc-out">—</div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6 mb-3">
            <div class="stat-card" style="background:linear-gradient(135deg,#fd7e14,#c85d00);">
                <div class="label"><i class="fa fa-phone-alt"></i> Total Incoming</div>
                <div class="value" id="sc-in">—</div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6 mb-3">
            <div class="stat-card" style="background:linear-gradient(135deg,#6f42c1,#4d2d8b);">
                <div class="label"><i class="fa fa-clock"></i> Busiest Hour</div>
                <div class="value" id="sc-peak" style="font-size:20px;">—</div>
            </div>
        </div>
    </div>

    {{-- ── Filters Card ── --}}
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header pb-0">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <h5 class="mb-0"><i class="fa fa-filter me-1"></i> Report Filters</h5>
                        <button class="btn btn-success btn-sm" onclick="exportCSV()">
                            <i class="fa fa-file-excel"></i> Export CSV
                        </button>
                    </div>
                </div>
                <div class="card-body pb-3">
                    {{-- Filters --}}
                    <div class="row align-items-end g-2">
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">From Date</label>
                            <input type="date" class="form-control" id="date-from" value="{{ now()->format('Y-m-d') }}">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">To Date</label>
                            <input type="date" class="form-control" id="date-to" value="{{ now()->format('Y-m-d') }}">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Filter by User</label>
                            <select class="form-control select2" id="filter-user">
                                <option value="">All Users</option>
                                @foreach($users as $u)
                                    <option value="{{ $u->id }}">{{ $u->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">&nbsp;</label>
                            <button class="btn btn-primary w-100" onclick="loadReport()">
                                <i class="fa fa-search"></i> Generate Report
                            </button>
                        </div>
                    </div>
                    <p class="text-muted small mt-3 mb-0" id="period-label"></p>
                </div>
            </div>
        </div>
    </div>

    {{-- ── Per-User Hourly Heatmap (First) ── --}}
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header pb-0">
                    <h5 class="mb-0">
                        Per-User Hourly Heatmap
                        <small class="text-muted" style="font-size:13px;">(click a row to expand bar chart)</small>
                    </h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered heatmap-table" id="heatmap-table">
                            <thead class="table-dark">
                                <tr id="heatmap-head">
                                    <th>User</th>
                                    {{-- Hours injected by JS --}}
                                </tr>
                            </thead>
                            <tbody id="heatmap-body">
                                <tr>
                                    <td colspan="20" class="text-center py-4">
                                        <span class="spinner-border spinner-border-sm"></span> Loading...
                                    </td>
                                </tr>
                            </tbody>
                            <tfoot id="heatmap-foot" class="table-light fw-bold" style="display:none;">
                            </tfoot>
                        </table>
                    </div>

                    {{-- Legend --}}
                    <div class="d-flex align-items-center gap-3 mt-3 flex-wrap">
                        <small class="text-muted fw-semibold">Intensity (total/hour):</small>
                        <span class="heat-cell heat-0 px-2 py-1">0</span>
                        <span class="heat-cell heat-1 px-2 py-1">1-3</span>
                        <span class="heat-cell heat-2 px-2 py-1">4-7</span>
                        <span class="heat-cell heat-3 px-2 py-1">8-12</span>
                        <span class="heat-cell heat-4 px-2 py-1">13-18</span>
                        <span class="heat-cell heat-5 px-2 py-1">19-25</span>
                        <span class="heat-cell heat-6 px-2 py-1">26-35</span>
                        <span class="heat-cell heat-max px-2 py-1">36+</span>
                        <span class="ms-3 text-muted small">
                            &nbsp;<strong>O</strong> = Outgoing &nbsp;|&nbsp; <strong>I</strong> = Incoming
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ── Per-User Summary Table ── --}}
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header pb-0">
                    <h5 class="mb-0">Per-User Call Summary</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover table-bordered mb-0" id="summary-table">
                            <thead class="table-dark">
                                <tr>
                                    <th>#</th>
                                    <th>User</th>
                                    <th class="text-center">Total Calls</th>
                                    <th class="text-center text-success">Outgoing</th>
                                    <th class="text-center text-warning">Incoming</th>
                                    <th class="text-center text-info">Out %</th>
                                    <th class="text-center text-purple">Peak Hour</th>
                                    <th class="text-center">Peak Count</th>
                                </tr>
                            </thead>
                            <tbody id="summary-tbody">
                                <tr>
                                    <td colspan="8" class="text-center py-4">
                                        <span class="spinner-border spinner-border-sm"></span> Loading...
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ── Global Chart Card (Bottom) ── --}}
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header pb-0">
                    <h5 class="mb-0">Overall Hourly Call Volume (All Users)</h5>
                </div>
                <div class="card-body">
                    <div style="position:relative; height:300px;">
                        <canvas id="global-chart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
$(document).ready(function () {
    $('#filter-user').select2({ placeholder: 'All Users', allowClear: true, width: '100%' });
    loadReport();
});

let globalChart = null;
let reportData  = null;

function loadReport() {
    const dateFrom = $('#date-from').val();
    const dateTo   = $('#date-to').val();
    const userId   = $('#filter-user').val();

    const spinner = '<tr><td colspan="20" class="text-center py-4"><span class="spinner-border spinner-border-sm"></span> Loading...</td></tr>';
    $('#heatmap-body, #summary-tbody').html(spinner);

    $.ajax({
        url: '{{ route("admin.reports.call-log-analysis") }}',
        method: 'GET',
        data: { date_from: dateFrom, date_to: dateTo, user_id: userId },
        success: function (res) {
            if (!res.success) return;
            reportData = res;
            $('#period-label').text('Showing data from ' + res.period.from + ' to ' + res.period.to);
            renderSummaryCards(res);
            renderGlobalChart(res.hours, res.global_hourly);
            renderSummaryTable(res.users);
            renderHeatmap(res.hours, res.users, res.global_hourly);
        },
        error: function () {
            $('#heatmap-body').html('<tr><td colspan="20" class="text-center text-danger">Error loading report.</td></tr>');
            $('#summary-tbody').html('<tr><td colspan="8" class="text-center text-danger">Error loading report.</td></tr>');
        }
    });
}

/* ── Summary Cards ── */
function renderSummaryCards(res) {
    const totalOut = res.global_hourly.reduce((s, h) => s + h.outgoing, 0);
    const totalIn  = res.global_hourly.reduce((s, h) => s + h.incoming, 0);
    const total    = totalOut + totalIn;
    const peak     = res.global_hourly.reduce((best, h) => h.total > best.total ? h : best, res.global_hourly[0] || {});
    $('#sc-total').text(total);
    $('#sc-calls').text(res.users.reduce((s, u) => s + u.total_calls, 0));
    $('#sc-out').text(formatDuration(totalOut));
    $('#sc-in').text(formatDuration(totalIn));
    $('#sc-peak').text((peak && peak.total > 0) ? (peak.label + ' (' + formatDuration(peak.total) + ')') : '—');
}

/* ── Helpers ── */
function formatDuration(seconds) {
    if (!seconds) return '0s';
    const h = Math.floor(seconds / 3600);
    const m = Math.floor((seconds % 3600) / 60);
    const s = Math.floor(seconds % 60);
    if (h > 0) return h + 'h ' + m + 'm';
    if (m > 0) return m + 'm ' + s + 's';
    return s + 's';
}

function formatDurationCompact(seconds) {
    if (!seconds) return '0m';
    const h = Math.floor(seconds / 3600);
    const m = Math.floor((seconds % 3600) / 60);
    if (h > 0) return h + 'h' + m + 'm';
    if (m > 0) return m + 'm';
    return '<1m';
}

/* ── Global Chart ── */
function renderGlobalChart(hours, globalHourly) {
    const ctx = document.getElementById('global-chart').getContext('2d');
    if (globalChart) globalChart.destroy();

    globalChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: hours,
            datasets: [
                {
                    label: 'Outgoing (mins)',
                    data: globalHourly.map(h => (h.outgoing / 60).toFixed(1)),
                    backgroundColor: 'rgba(40,167,69,0.75)',
                    borderColor: '#28a745',
                    borderWidth: 1,
                    borderRadius: 4,
                },
                {
                    label: 'Incoming (mins)',
                    data: globalHourly.map(h => (h.incoming / 60).toFixed(1)),
                    backgroundColor: 'rgba(253,126,20,0.75)',
                    borderColor: '#fd7e14',
                    borderWidth: 1,
                    borderRadius: 4,
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'top' },
                tooltip: {
                    callbacks: {
                        afterBody: function(items) {
                            const idx = items[0].dataIndex;
                            const h = globalHourly[idx];
                            return 'Total Time: ' + formatDuration(h.total) + ' | Calls: ' + h.total_count;
                        }
                    }
                }
            },
            scales: {
                x: { stacked: false, grid: { display: false } },
                y: { beginAtZero: true, title: { display: true, text: 'Minutes' } }
            }
        }
    });
}

/* ── Heatmap ── */
function getHeatClass(val, max) {
    if (val === 0) return 'heat-0';
    const pct = val / max;
    if (pct <= 0.08) return 'heat-1';
    if (pct <= 0.18) return 'heat-2';
    if (pct <= 0.30) return 'heat-3';
    if (pct <= 0.45) return 'heat-4';
    if (pct <= 0.65) return 'heat-5';
    if (pct <= 0.85) return 'heat-6';
    return 'heat-max';
}

function renderHeatmap(hours, users, globalHourly) {
    /* Build header */
    let headHtml = '<th>User</th>';
    hours.forEach(h => {
        headHtml += `<th>${h}</th>`;
    });
    headHtml += '<th>Total</th>';
    $('#heatmap-head').html(headHtml);

    if (!users || users.length === 0) {
        $('#heatmap-body').html('<tr><td colspan="' + (hours.length + 2) + '" class="text-center py-4">No data for this period.</td></tr>');
        return;
    }

    /* Find global max total for colour scale */
    let globalMax = 1;
    users.forEach(u => u.hourly.forEach(h => { if (h.total > globalMax) globalMax = h.total; }));

    let html = '';
    users.forEach(function(u, idx) {
        html += `<tr class="user-row-toggle" data-user-idx="${idx}" title="Click to expand per-hour chart">`;
        html += `<td class="user-name">${u.user}</td>`;

        u.hourly.forEach(function(h) {
            const cls = getHeatClass(h.total, globalMax);
            const tip = h.label + ' | Out: ' + formatDuration(h.outgoing) + ' (' + h.out_count + ' calls) | In: ' + formatDuration(h.incoming) + ' (' + h.inc_count + ' calls)';

            if (h.total === 0) {
                /* Empty slot — compact zero display */
                html += `<td title="${tip}"><span class="heat-cell ${cls} d-block">—</span></td>`;
            } else {
                /* Split O / I display */
                html += `<td title="${tip}">
                    <span class="heat-cell ${cls}">
                        <span class="io-out">O:${formatDurationCompact(h.outgoing)}</span>
                        <span class="io-in">I:${formatDurationCompact(h.incoming)}</span>
                    </span>
                </td>`;
            }
        });

        html += `<td><strong>${formatDurationCompact(u.total_time)}</strong><br><small class="text-muted">${u.total_calls} calls</small></td>`;
        html += `</tr>`;

        /* Expandable mini-chart row */
        html += `<tr class="user-mini-chart" id="mini-chart-row-${idx}">
                    <td colspan="${hours.length + 2}" style="padding:12px 18px;">
                        <div style="position:relative;height:200px;">
                            <canvas id="mini-chart-${idx}"></canvas>
                        </div>
                    </td>
                 </tr>`;
    });
    $('#heatmap-body').html(html);

    /* Build footer totals */
    if (globalHourly && globalHourly.length > 0) {
        let footHtml = '<tr><td class="text-uppercase text-end pe-3" style="font-size:11px;letter-spacing:.5px;">Total Time</td>';
        let grandTotalTime = 0;
        let grandTotalCalls = 0;
        
        globalHourly.forEach(h => {
            if (h.total === 0) {
                footHtml += `<td class="text-center text-muted">—</td>`;
            } else {
                footHtml += `<td>
                    <span class="heat-cell" style="background:#e9ecef;color:#333;font-weight:600;border:1px solid #ddd;">
                        <span class="io-out">O:${formatDurationCompact(h.outgoing)}</span>
                        <span class="io-in">I:${formatDurationCompact(h.incoming)}</span>
                    </span>
                </td>`;
            }
            grandTotalTime += h.total;
            grandTotalCalls += h.total_count;
        });
        
        footHtml += `<td><strong>${formatDurationCompact(grandTotalTime)}</strong><br><small class="text-muted">${grandTotalCalls} calls</small></td></tr>`;
        $('#heatmap-foot').html(footHtml).show();
    } else {
        $('#heatmap-foot').hide();
    }

    /* Row click → expand mini chart */
    $(document).off('click', '.user-row-toggle').on('click', '.user-row-toggle', function() {
        const idx  = $(this).data('user-idx');
        const row  = $(`#mini-chart-row-${idx}`);
        const user = users[idx];

        if (row.is(':visible')) { row.hide(); return; }
        row.show();

        /* Render mini chart only once */
        if ($(`#mini-chart-${idx}`).data('rendered')) return;
        $(`#mini-chart-${idx}`).data('rendered', true);

        const ctx2 = document.getElementById(`mini-chart-${idx}`).getContext('2d');
        new Chart(ctx2, {
            type: 'bar',
            data: {
                labels: user.hourly.map(h => h.label),
                datasets: [
                    {
                        label: 'Outgoing',
                        data: user.hourly.map(h => h.outgoing),
                        backgroundColor: 'rgba(40,167,69,0.8)',
                        borderRadius: 3,
                    },
                    {
                        label: 'Incoming',
                        data: user.hourly.map(h => h.incoming),
                        backgroundColor: 'rgba(253,126,20,0.8)',
                        borderRadius: 3,
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'top', labels: { boxWidth: 12 } },
                    title: { display: true, text: user.user + ' — Hourly Breakdown' }
                },
                scales: {
                    x: { grid: { display: false } },
                    y: { beginAtZero: true, ticks: { stepSize: 1 } }
                }
            }
        });
    });
}

/* ── Summary Table ── */
function renderSummaryTable(users) {
    if (!users || users.length === 0) {
        $('#summary-tbody').html('<tr><td colspan="8" class="text-center py-4">No data for this period.</td></tr>');
        return;
    }

    let html = '';
    users.forEach(function(u, i) {
        const outPct  = u.total_calls > 0 ? ((u.total_out / u.total_calls) * 100).toFixed(1) : '0.0';
        const barW    = Math.min(outPct, 100);
        const rankCls = i === 0 ? 'table-success' : i === 1 ? 'table-info' : '';

        html += `<tr class="${rankCls}">
            <td>${i + 1}</td>
            <td><strong>${u.user}</strong></td>
            <td class="text-center"><strong>${u.total_calls}</strong></td>
            <td class="text-center text-success">${u.total_out}</td>
            <td class="text-center text-warning">${u.total_in}</td>
            <td class="text-center">
                <div class="d-flex align-items-center gap-1">
                    <div class="progress flex-grow-1" style="height:16px;">
                        <div class="progress-bar bg-success" style="width:${barW}%"></div>
                    </div>
                    <small>${outPct}%</small>
                </div>
            </td>
            <td class="text-center"><span class="badge badge-primary">${u.peak_hour}</span></td>
            <td class="text-center">${u.peak_total}</td>
        </tr>`;
    });
    $('#summary-tbody').html(html);
}

/* ── CSV Export ── */
function exportCSV() {
    if (!reportData || !reportData.users || reportData.users.length === 0) {
        alert('No data to export. Please generate the report first.');
        return;
    }

    const hours = reportData.hours;
    let csv = 'User,Total Calls,Outgoing,Incoming,Peak Hour,Peak Count';
    hours.forEach(h => { csv += ',' + h + ' (Out),' + h + ' (In)'; });
    csv += '\n';

    reportData.users.forEach(function(u) {
        csv += `"${u.user}",${u.total_calls},${u.total_out},${u.total_in},"${u.peak_hour}",${u.peak_total}`;
        u.hourly.forEach(h => { csv += ',' + h.outgoing + ',' + h.incoming; });
        csv += '\n';
    });

    /* Global totals row */
    const gh     = reportData.global_hourly;
    const gTotal = gh.reduce((s,h) => s + h.total, 0);
    const gOut   = gh.reduce((s,h) => s + h.outgoing, 0);
    const gIn    = gh.reduce((s,h) => s + h.incoming, 0);
    csv += `"ALL USERS (Total)",${gTotal},${gOut},${gIn},,`;
    gh.forEach(h => { csv += ',' + h.outgoing + ',' + h.incoming; });
    csv += '\n';

    const blob = new Blob([csv], { type: 'text/csv' });
    const a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = 'hourly_call_analysis_' + $('#date-from').val() + '_to_' + $('#date-to').val() + '.csv';
    a.click();
}
</script>
@endpush
@endsection
