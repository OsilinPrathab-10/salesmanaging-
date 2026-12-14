@extends('layouts.master')

@section('title', 'Overview')

@section('main_content')
    <style>
        /* ─── Stat Cards ─── */
        .border-left-primary   { border-left: 4px solid var(--theme-deafult) !important; }
        .border-left-success   { border-left: 4px solid #51bb25 !important; }
        .border-left-warning   { border-left: 4px solid #f8d62b !important; }
        .border-left-info      { border-left: 4px solid #16C7F9 !important; }
        .border-left-danger    { border-left: 4px solid #FC4438 !important; }
        .border-left-secondary { border-left: 4px solid #6c757d !important; }

        .icon-box {
            width: 50px; height: 50px;
            display: flex; align-items: center; justify-content: center;
            border-radius: 8px;
        }
        .bg-light-primary   { background-color: rgba(23,100,70,0.1) !important; }
        .bg-light-success   { background-color: rgba(81,187,37,0.1)   !important; }
        .bg-light-warning   { background-color: rgba(248,214,43,0.1)  !important; }
        .bg-light-info      { background-color: rgba(22,199,249,0.1)  !important; }
        .bg-light-danger    { background-color: rgba(252,68,56,0.1)   !important; }
        .bg-light-secondary { background-color: rgba(108,117,125,0.1) !important; }

        .text-truncate { overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }

        .badge-light-primary {
            background-color: rgba(23,100,70,0.1);
            color: var(--theme-deafult);
        }

        /* ─── Status Cards ─── */
        .status-card {
            border-radius: 12px;
            border: none;
            box-shadow: 0 2px 12px rgba(0,0,0,0.07);
            transition: transform 0.18s, box-shadow 0.18s;
            cursor: pointer;
            overflow: hidden;
        }
        .status-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 22px rgba(0,0,0,0.13);
        }
        .status-card .status-count {
            font-size: 1.85rem;
            font-weight: 700;
            line-height: 1;
        }
        .status-card .status-label {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #8e9db9;
            font-weight: 600;
        }
        .status-card .status-icon {
            width: 40px; height: 40px;
            border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            font-size: 16px;
        }
        .status-progress-bar {
            height: 5px;
            border-radius: 3px;
            background: #eef0f7;
            overflow: hidden;
            margin-top: 8px;
        }
        .status-progress-fill {
            height: 100%;
            border-radius: 3px;
            transition: width 0.8s ease;
        }
        /* ─── Child status indent ─── */
        .status-child-badge {
            font-size: 9px;
            padding: 2px 6px;
            border-radius: 10px;
            opacity: 0.75;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }

        /* ══════════════════════════════════════
           INTERACTIVE STATUS GRAPH WIDGET
        ══════════════════════════════════════ */
        .status-graph-card {
            border-radius: 18px;
            border: none;
            box-shadow: 0 4px 32px rgba(23,100,70,0.10), 0 1.5px 6px rgba(0,0,0,0.06);
            background: #fff;
            overflow: hidden;
        }
        .status-graph-header {
            background: linear-gradient(135deg, #176446 0%, #368363 60%, #719647 100%);
            padding: 22px 28px 18px;
            color: #fff;
        }
        .status-graph-header h5 {
            font-size: 1.15rem;
            font-weight: 700;
            margin: 0 0 2px;
            letter-spacing: -0.01em;
        }
        .status-graph-header p {
            font-size: 12px;
            opacity: 0.82;
            margin: 0;
        }
        .status-graph-header .total-pill {
            background: rgba(255,255,255,0.22);
            border: 1px solid rgba(255,255,255,0.35);
            border-radius: 50px;
            padding: 4px 14px;
            font-size: 13px;
            font-weight: 700;
            color: #fff;
            white-space: nowrap;
            backdrop-filter: blur(6px);
        }

        /* chart-type toggle buttons */
        .chart-type-btn {
            border: 1.5px solid rgba(255,255,255,0.45);
            background: rgba(255,255,255,0.12);
            color: rgba(255,255,255,0.85);
            border-radius: 8px;
            padding: 5px 13px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        .chart-type-btn:hover {
            background: rgba(255,255,255,0.25);
            color: #fff;
        }
        .chart-type-btn.active {
            background: #fff;
            color: #176446;
            border-color: #fff;
            box-shadow: 0 2px 8px rgba(0,0,0,0.12);
        }

        /* date-range filter pills */
        .date-filter-pill {
            border: 1.5px solid rgba(255,255,255,0.4);
            background: rgba(255,255,255,0.10);
            color: rgba(255,255,255,0.8);
            border-radius: 50px;
            padding: 4px 13px;
            font-size: 11px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.18s;
            user-select: none;
        }
        .date-filter-pill:hover {
            background: rgba(255,255,255,0.22);
            color: #fff;
        }
        .date-filter-pill.active {
            background: #fff;
            color: #176446;
            border-color: #fff;
            box-shadow: 0 2px 8px rgba(0,0,0,0.12);
        }

        /* canvas wrapper */
        .status-chart-wrap {
            position: relative;
            min-height: 340px;
            padding: 20px 24px 8px;
        }
        #statusMainChartCanvas {
            max-height: 360px;
        }
        .chart-overlay-spinner {
            position: absolute;
            inset: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(255,255,255,0.7);
            backdrop-filter: blur(3px);
            z-index: 10;
            border-radius: 0 0 18px 18px;
        }

        /* legend strip */
        .status-legend-strip {
            display: flex;
            flex-wrap: wrap;
            gap: 8px 14px;
            padding: 10px 24px 16px;
            border-top: 1px solid #f0f1f7;
        }
        .legend-dot {
            width: 10px; height: 10px;
            border-radius: 3px;
            flex-shrink: 0;
            margin-top: 3px;
        }
        .legend-item {
            display: flex;
            align-items: flex-start;
            gap: 6px;
            font-size: 11.5px;
            color: #5a6170;
            cursor: pointer;
            transition: opacity 0.15s;
        }
        .legend-item:hover { opacity: 0.7; }
        .legend-item strong {
            font-weight: 700;
            display: block;
            line-height: 1;
        }
        .legend-item span {
            display: block;
            font-size: 10px;
            color: #adb5bd;
            line-height: 1.1;
        }

        /* summary stats row inside the widget */
        .chart-summary-bar {
            display: flex;
            gap: 0;
            border-top: 1px solid #f0f1f7;
            overflow-x: auto;
        }
        .chart-summary-item {
            flex: 1;
            min-width: 110px;
            padding: 12px 16px;
            border-right: 1px solid #f0f1f7;
            text-align: center;
        }
        .chart-summary-item:last-child { border-right: none; }
        .chart-summary-item .csi-val {
            font-size: 1.3rem;
            font-weight: 800;
            line-height: 1;
            display: block;
        }
        .chart-summary-item .csi-lbl {
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #adb5bd;
            font-weight: 600;
            margin-top: 2px;
        }
    </style>

    <div class="container-fluid">
        <section class="tc-dashboard-heading" aria-labelledby="overview-title">
            <div>
                <h1 id="overview-title">Sales overview</h1>
                <p>Track your pipeline and follow-ups.</p>
            </div>
            @can('leads.view')
                <a class="tc-hero-link" href="{{ route('admin.leads.index') }}">
                    Open leads <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                </a>
            @endcan
        </section>
    </div>

    <!-- Container-fluid starts-->
    <div class="container-fluid">

        <!-- ═══ Statistics Summary Cards ═══ -->
        <div class="row row-cols-2 row-cols-sm-3 row-cols-xl-5 g-3" id="stats-cards">

            <!-- TODAY'S LEADS -->
            <div class="col">
                <a href="{{ route('admin.leads.index') }}?date_from={{ now()->toDateString() }}&date_to={{ now()->toDateString() }}" class="text-decoration-none">
                    <div class="card border-0 shadow-sm" style="border-left:4px solid #176446 !important;cursor:pointer;">
                        <div class="card-body py-3">
                            <div class="d-flex align-items-center justify-content-between">
                                <div>
                                    <p class="mb-1 text-muted" style="font-size:11px;">TODAY'S LEADS</p>
                                    <h3 class="mb-0 text-primary fw-bold" id="today-leads">
                                        <span class="spinner-border spinner-border-sm"></span>
                                    </h3>
                                </div>
                                <div style="background:rgba(23,100,70,0.12);width:44px;height:44px;border-radius:10px;display:flex;align-items:center;justify-content:center;">
                                    <i class="fa-regular fa-calendar-check text-primary" style="font-size:18px;"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </a>
            </div>

            <!-- THIS MONTH -->
            <div class="col">
                <a href="{{ route('admin.leads.index') }}?date_from={{ now()->startOfMonth()->toDateString() }}&date_to={{ now()->endOfMonth()->toDateString() }}" class="text-decoration-none">
                    <div class="card border-0 shadow-sm" style="border-left:4px solid #51bb25 !important;cursor:pointer;">
                        <div class="card-body py-3">
                            <div class="d-flex align-items-center justify-content-between">
                                <div>
                                    <p class="mb-1 text-muted" style="font-size:11px;">THIS MONTH</p>
                                    <h3 class="mb-0 text-success fw-bold" id="month-leads">
                                        <span class="spinner-border spinner-border-sm"></span>
                                    </h3>
                                </div>
                                <div style="background:rgba(81,187,37,0.12);width:44px;height:44px;border-radius:10px;display:flex;align-items:center;justify-content:center;">
                                    <i class="fa-regular fa-calendar text-success" style="font-size:18px;"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </a>
            </div>

            <!-- TOTAL LEADS -->
            <div class="col">
                <div class="card border-0 shadow-sm" style="border-left:4px solid #6c757d !important;">
                    <div class="card-body py-3">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <p class="mb-1 text-muted" style="font-size:11px;">TOTAL LEADS</p>
                                <h3 class="mb-0 fw-bold text-dark" id="total-leads">
                                    <span class="spinner-border spinner-border-sm"></span>
                                </h3>
                            </div>
                            <div style="background:rgba(108,117,125,0.12);width:44px;height:44px;border-radius:10px;display:flex;align-items:center;justify-content:center;">
                                <i class="fa fa-users text-secondary" style="font-size:18px;"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- CONVERTED -->
            <div class="col">
                <div class="card border-0 shadow-sm" style="border-left:4px solid #f8d62b !important;">
                    <div class="card-body py-3">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <p class="mb-1 text-muted" style="font-size:11px;">CONVERTED</p>
                                <h3 class="mb-0 fw-bold" style="color:#c49e00;" id="converted-leads">
                                    <span class="spinner-border spinner-border-sm"></span>
                                </h3>
                            </div>
                            <div style="background:rgba(248,214,43,0.12);width:44px;height:44px;border-radius:10px;display:flex;align-items:center;justify-content:center;">
                                <i class="fa fa-check-circle" style="color:#c49e00;font-size:18px;"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- OVERDUE -->
            <div class="col">
                <div class="card border-0 shadow-sm" style="border-left:4px solid #FC4438 !important;">
                    <div class="card-body py-3">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <p class="mb-1 text-muted" style="font-size:11px;">OVERDUE</p>
                                <h3 class="mb-0 text-danger fw-bold" id="overdue-leads">
                                    <span class="spinner-border spinner-border-sm"></span>
                                </h3>
                            </div>
                            <div style="background:rgba(252,68,56,0.12);width:44px;height:44px;border-radius:10px;display:flex;align-items:center;justify-content:center;">
                                <i class="fa fa-exclamation-triangle text-danger" style="font-size:18px;"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div><!-- /stats-cards -->

        <!-- ═══ Lead Inflow + Source Charts ═══ -->
        <div class="row mt-3">
            <div class="col-xl-8 col-md-12">
                <div class="card">
                    <div class="card-header pb-0">
                        <h5>Lead Inflow Trend (Last 30 Days)</h5>
                    </div>
                    <div class="card-body">
                        <div class="tc-chart-frame">
                            <canvas id="leadInflowChart" role="img" aria-label="Lead inflow over the last 30 days"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-4 col-md-12">
                <div class="card">
                    <div class="card-header pb-0">
                        <h5>Lead Sources</h5>
                    </div>
                    <div class="card-body">
                        <div class="tc-chart-frame">
                            <canvas id="leadSourceChart" role="img" aria-label="Lead sources"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ═══ INTERACTIVE STATUS DISTRIBUTION GRAPH ═══ -->
        <div class="row mt-3">
            <div class="col-12">
                <div class="status-graph-card">

                    <!-- Gradient Header -->
                    <div class="status-graph-header">
                        <div class="d-flex flex-wrap align-items-start justify-content-between gap-3">
                            <div>
                                <h5><i class="fa fa-chart-bar me-2" style="opacity:.85;"></i>Lead Status Distribution</h5>
                                <p>Interactive breakdown of leads across all pipeline stages</p>
                            </div>
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <span class="total-pill" id="status-graph-total">
                                    <span class="spinner-border spinner-border-sm" style="width:12px;height:12px;"></span>
                                </span>
                            </div>
                        </div>

                        <!-- Controls row -->
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3">

                            <!-- Chart type switcher -->
                            <div class="d-flex gap-2" id="chart-type-switcher" role="group" aria-label="Chart type">
                                <button class="chart-type-btn active" data-type="bar" id="btn-type-bar">
                                    <i class="fa fa-bars"></i> Bar
                                </button>
                                <button class="chart-type-btn" data-type="doughnut" id="btn-type-doughnut">
                                    <i class="fa fa-circle-o"></i> Donut
                                </button>
                                <button class="chart-type-btn" data-type="radar" id="btn-type-radar">
                                    <i class="fa fa-dot-circle-o"></i> Radar
                                </button>
                            </div>

                            <!-- Date range filters -->
                            <div class="d-flex gap-1 flex-wrap" id="date-filter-group" aria-label="Date range filter">
                                <span class="date-filter-pill" data-range="today" id="filter-today">Today</span>
                                <span class="date-filter-pill" data-range="week" id="filter-week">This Week</span>
                                <span class="date-filter-pill" data-range="month" id="filter-month">This Month</span>
                                <span class="date-filter-pill active" data-range="all" id="filter-all">All Time</span>
                            </div>

                        </div>
                    </div>

                    <!-- Chart area -->
                    <div class="status-chart-wrap">
                        <canvas id="statusMainChartCanvas"></canvas>
                        <div class="chart-overlay-spinner" id="statusMainChartLoading">
                            <div class="spinner-border text-primary" style="width:2.5rem;height:2.5rem;"></div>
                        </div>
                    </div>

                    <!-- Summary stat strip -->
                    <div class="chart-summary-bar" id="status-summary-bar">
                        <div class="chart-summary-item">
                            <span class="csi-val" id="csi-total">—</span>
                            <span class="csi-lbl">Total Leads</span>
                        </div>
                        <div class="chart-summary-item">
                            <span class="csi-val" id="csi-statuses">—</span>
                            <span class="csi-lbl">Statuses</span>
                        </div>
                        <div class="chart-summary-item">
                            <span class="csi-val" id="csi-top">—</span>
                            <span class="csi-lbl">Top Status</span>
                        </div>
                        <div class="chart-summary-item">
                            <span class="csi-val" id="csi-top-pct">—</span>
                            <span class="csi-lbl">Share</span>
                        </div>
                    </div>

                    <!-- Color legend -->
                    <div class="status-legend-strip" id="status-legend-strip">
                        <span class="text-muted" style="font-size:12px;"><span class="spinner-border spinner-border-sm"></span> Loading…</span>
                    </div>

                </div>
            </div>
        </div>

        <!-- ═══ Status Cards Grid ═══ -->
        <div class="row mt-3">
            <div class="col-12">
                <div class="card">
                    <div class="card-header pb-0 d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Status-wise Lead Report</h5>
                        <span class="badge badge-light-primary" id="status-count-badge">0 Statuses</span>
                    </div>
                    <div class="card-body">
                        <div class="row g-3" id="status-cards-container">
                            <div class="col-12 text-center py-4">
                                <span class="spinner-border spinner-border-sm"></span> Loading status data…
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ═══ Product-wise Lead Distribution ═══ -->
        <div class="row mt-3">
            <div class="col-xl-12">
                <div class="card">
                    <div class="card-header pb-0">
                        <div class="d-flex justify-content-between align-items-center">
                            <h5>Product-wise Lead Distribution</h5>
                            <span class="badge badge-light-primary" id="product-total-count">0 Products</span>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row" id="product-stats-container">
                            <div class="col-12 text-center py-4">
                                <span class="spinner-border spinner-border-sm"></span> Loading product statistics...
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>
    <!-- Container-fluid Ends-->

    @push('scripts')
        <script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>
        <script src="{{ asset('assets/js/dashboard-charts.js') }}"></script>
        <script>
        /* ══════════════════════════════════════════════════
           DASHBOARD BOOTSTRAP
        ══════════════════════════════════════════════════ */
        $(document).ready(function () {
            loadDashboardStats();
            loadLeadInflowTrend();
            loadLeadSourceDistribution();
            loadProductWiseLeads();
            loadStatusWiseLeads();

            // Refresh summary counts every 60 s
            setInterval(function () {
                loadDashboardStats();
                loadProductWiseLeads();
                loadStatusWiseLeads();
            }, 60000);

            /* ── Chart-type switcher ── */
            $('#chart-type-switcher').on('click', '.chart-type-btn', function () {
                $('#chart-type-switcher .chart-type-btn').removeClass('active');
                $(this).addClass('active');
                currentChartType = $(this).data('type');
                rebuildMainChart();
            });

            /* ── Date filter pills ── */
            $('#date-filter-group').on('click', '.date-filter-pill', function () {
                $('#date-filter-group .date-filter-pill').removeClass('active');
                $(this).addClass('active');
                currentDateRange = $(this).data('range');
                loadStatusWiseLeads();
            });
        });

        /* ══════════════════════════════════════════════════
           SUMMARY STATS
        ══════════════════════════════════════════════════ */
        function loadDashboardStats() {
            $.ajax({
                url: '{{ route("admin.dashboard.stats") }}',
                method: 'GET',
                success: function (res) {
                    if (res.success) {
                        $('#today-leads').text(res.data.today_leads);
                        $('#month-leads').text(res.data.this_month_leads);
                        $('#total-leads').text(res.data.total_leads);
                        $('#converted-leads').text(res.data.converted_leads);
                        $('#overdue-leads').text(res.data.overdue_leads);
                    }
                },
                error: function () {
                    $('#today-leads, #month-leads, #total-leads, #converted-leads, #overdue-leads').text('--');
                }
            });
        }

        /* ══════════════════════════════════════════════════
           PRODUCT-WISE
        ══════════════════════════════════════════════════ */
        function loadProductWiseLeads() {
            $.ajax({
                url: '{{ route("admin.dashboard.product-wise-leads") }}',
                method: 'GET',
                success: function (res) {
                    if (res.success && res.data.length > 0) {
                        renderProductStats(res.data);
                    } else {
                        $('#product-stats-container').html('<div class="col-12 text-center py-4"><p class="text-muted">No product data available</p></div>');
                    }
                },
                error: function () {
                    $('#product-stats-container').html('<div class="col-12 text-center py-4"><p class="text-danger">Error loading product statistics</p></div>');
                }
            });
        }

        function renderProductStats(products) {
            const colors = ['primary','success','warning','info','danger','secondary'];
            let html = '';
            products.forEach(function (p, i) {
                const c = colors[i % colors.length];
                html += `
                    <div class="col-xl-3 col-md-4 col-sm-6 mb-3">
                        <div class="card border-left-${c}">
                            <div class="card-body">
                                <div class="d-flex align-items-center justify-content-between">
                                    <div class="flex-grow-1">
                                        <h6 class="f-w-500 mb-2 text-truncate" title="${p.product_name}">${p.product_name}</h6>
                                        <h3 class="mb-0 text-${c}">${p.lead_count}</h3>
                                        <small class="text-muted">Leads</small>
                                    </div>
                                    <div class="flex-shrink-0">
                                        <div class="icon-box bg-light-${c}">
                                            <i class="fa fa-box text-${c}"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>`;
            });
            $('#product-stats-container').html(html);
            $('#product-total-count').text(products.length + ' Product' + (products.length !== 1 ? 's' : ''));
        }

        /* ══════════════════════════════════════════════════
           STATUS-WISE  ─  Interactive Graph
        ══════════════════════════════════════════════════ */
        let statusMainChart = null;
        let currentChartType = 'bar';   // bar | doughnut | radar
        let currentDateRange = 'all';   // today | week | month | all
        let cachedStatusData   = [];
        let cachedStatusTotal  = 0;

        /* Helper: hex -> rgba */
        function hexToRgba(hex, alpha) {
            hex = (hex || '#6c757d').replace('#', '');
            if (hex.length === 3) hex = hex.split('').map(c => c + c).join('');
            const r = parseInt(hex.substring(0,2), 16);
            const g = parseInt(hex.substring(2,4), 16);
            const b = parseInt(hex.substring(4,6), 16);
            return `rgba(${r},${g},${b},${alpha})`;
        }

        function loadStatusWiseLeads() {
            // Show loading overlay
            $('#statusMainChartLoading').show();

            // Build query params for date filter
            const params = buildDateFilterParams();

            $.ajax({
                url: '{{ route("admin.dashboard.status-wise-leads") }}',
                method: 'GET',
                data: params,
                success: function (res) {
                    if (res.success) {
                        cachedStatusData  = res.data;
                        cachedStatusTotal = res.total;
                        buildMainChart(res.data, res.total);
                        renderStatusCards(res.data, res.total);
                        updateSummaryBar(res.data, res.total);
                        renderLegend(res.data, res.total);
                    } else {
                        showStatusError();
                    }
                },
                error: function () { showStatusError(); }
            });
        }

        /* Build date params for the request */
        function buildDateFilterParams() {
            const now  = new Date();
            const pad  = n => String(n).padStart(2,'0');
            const fmt  = d => `${d.getFullYear()}-${pad(d.getMonth()+1)}-${pad(d.getDate())}`;

            if (currentDateRange === 'today') {
                const t = fmt(now);
                return { date_from: t, date_to: t };
            }
            if (currentDateRange === 'week') {
                const day = now.getDay();
                const mon = new Date(now); mon.setDate(now.getDate() - ((day+6)%7));
                return { date_from: fmt(mon), date_to: fmt(now) };
            }
            if (currentDateRange === 'month') {
                const mon = new Date(now.getFullYear(), now.getMonth(), 1);
                return { date_from: fmt(mon), date_to: fmt(now) };
            }
            return {};  // all time — no filter
        }

        /* Rebuild with new type without re-fetching */
        function rebuildMainChart() {
            if (cachedStatusData.length) {
                buildMainChart(cachedStatusData, cachedStatusTotal);
            }
        }

        /* Master chart builder */
        function buildMainChart(statuses, total) {
            const canvas = document.getElementById('statusMainChartCanvas');
            if (!canvas) { $('#statusMainChartLoading').hide(); return; }

            if (statusMainChart) { statusMainChart.destroy(); statusMainChart = null; }

            const labels   = statuses.map(s => s.name);
            const counts   = statuses.map(s => s.lead_count);
            const hexColors  = statuses.map(s => s.color || '#6c757d');
            const bgColors   = hexColors.map(c => hexToRgba(c, currentChartType === 'bar' ? 0.82 : 0.80));
            const hoverBg    = hexColors.map(c => hexToRgba(c, 1));

            // Update header total pill
            $('#status-graph-total').text('Total: ' + total + ' Leads');

            /* ── Shared tooltip callback ── */
            const tooltipLabel = function (ctx) {
                const val  = currentChartType === 'bar' ? ctx.parsed.x : ctx.parsed;
                const tot  = counts.reduce((a,b) => a+b, 0);
                const pct  = tot > 0 ? ((val / tot) * 100).toFixed(1) : 0;
                return `  ${ctx.label}: ${val} leads  (${pct}%)`;
            };

            /* ── Config by type ── */
            let config;

            if (currentChartType === 'doughnut') {
                config = {
                    type: 'doughnut',
                    data: {
                        labels,
                        datasets: [{
                            data: counts,
                            backgroundColor: bgColors,
                            hoverBackgroundColor: hoverBg,
                            borderWidth: 3,
                            borderColor: '#fff',
                            hoverOffset: 12,
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        cutout: '60%',
                        animation: { animateRotate: true, duration: 700 },
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                backgroundColor: 'rgba(30,30,50,0.92)',
                                padding: 12,
                                cornerRadius: 10,
                                titleFont: { size: 13, weight: '700' },
                                bodyFont: { size: 12 },
                                callbacks: { label: tooltipLabel }
                            }
                        }
                    }
                };

            } else if (currentChartType === 'radar') {
                config = {
                    type: 'radar',
                    data: {
                        labels,
                        datasets: [{
                            label: 'Leads',
                            data: counts,
                            backgroundColor: 'rgba(23,100,70,0.18)',
                            borderColor: '#176446',
                            borderWidth: 2.5,
                            pointBackgroundColor: hexColors,
                            pointBorderColor: '#fff',
                            pointHoverRadius: 7,
                            pointRadius: 5,
                            pointBorderWidth: 2,
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        animation: { duration: 600 },
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                backgroundColor: 'rgba(30,30,50,0.92)',
                                padding: 12,
                                cornerRadius: 10,
                                titleFont: { size: 13, weight: '700' },
                                bodyFont: { size: 12 },
                                callbacks: {
                                    label: function(ctx) {
                                        const tot = counts.reduce((a,b)=>a+b,0);
                                        const pct = tot > 0 ? ((ctx.parsed.r/tot)*100).toFixed(1) : 0;
                                        return `  ${ctx.parsed.r} leads  (${pct}%)`;
                                    }
                                }
                            }
                        },
                        scales: {
                            r: {
                                ticks: { precision: 0, backdropColor: 'transparent', font: { size: 10 } },
                                pointLabels: { font: { size: 11 } },
                                grid: { color: 'rgba(0,0,0,0.07)' },
                            }
                        }
                    }
                };

            } else {
                /* ── Default: Horizontal Bar ── */
                config = {
                    type: 'bar',
                    data: {
                        labels,
                        datasets: [{
                            label: 'Leads',
                            data: counts,
                            backgroundColor: bgColors,
                            hoverBackgroundColor: hoverBg,
                            borderColor: hexColors,
                            borderWidth: 1.5,
                            borderRadius: 7,
                            borderSkipped: false,
                        }]
                    },
                    options: {
                        indexAxis: 'y',
                        responsive: true,
                        maintainAspectRatio: false,
                        animation: { duration: 600 },
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                mode: 'y',
                                intersect: false,
                                backgroundColor: 'rgba(30,30,50,0.92)',
                                padding: 12,
                                cornerRadius: 10,
                                titleFont: { size: 13, weight: '700' },
                                bodyFont: { size: 12 },
                                callbacks: { label: tooltipLabel }
                            }
                        },
                        scales: {
                            x: {
                                beginAtZero: true,
                                ticks: { precision: 0, font: { size: 11 } },
                                grid: { color: 'rgba(0,0,0,0.05)' }
                            },
                            y: {
                                ticks: { font: { size: 11, weight: '600' } },
                                grid: { display: false }
                            }
                        }
                    }
                };
            }

            statusMainChart = new Chart(canvas, config);
            $('#statusMainChartLoading').hide();
        }

        /* Summary stat strip */
        function updateSummaryBar(statuses, total) {
            const top = statuses.reduce((a, b) => b.lead_count > a.lead_count ? b : a, statuses[0] || {});
            const topPct = total > 0 && top ? ((top.lead_count / total)*100).toFixed(1)+'%' : '—';
            $('#csi-total').text(total);
            $('#csi-statuses').text(statuses.length);
            $('#csi-top').text(top ? top.name : '—');
            $('#csi-top-pct').text(topPct);
        }

        /* Color legend */
        function renderLegend(statuses, total) {
            if (!statuses.length) { $('#status-legend-strip').html('<span class="text-muted" style="font-size:12px;">No data</span>'); return; }
            let html = '';
            statuses.forEach(function(s) {
                const color = s.color || '#6c757d';
                const pct = total > 0 ? ((s.lead_count/total)*100).toFixed(1) : 0;
                html += `<div class="legend-item" title="${s.name}: ${s.lead_count} leads (${pct}%)">
                    <div class="legend-dot" style="background:${color};margin-top:4px;"></div>
                    <div>
                        <strong style="color:#374151;">${s.name}</strong>
                        <span>${s.lead_count} &nbsp;·&nbsp; ${pct}%</span>
                    </div>
                </div>`;
            });
            $('#status-legend-strip').html(html);
        }

        /* Status cards */
        function renderStatusCards(statuses, total) {
            if (!statuses.length) {
                $('#status-cards-container').html('<div class="col-12 text-center py-4"><p class="text-muted">No status data available</p></div>');
                return;
            }
            let html = '';
            statuses.forEach(function (s) {
                const pct = total > 0 ? ((s.lead_count / total) * 100).toFixed(1) : 0;
                const color = s.color || '#6c757d';
                const bgAlpha = hexToRgba(color, 0.1);
                const parentBadge = s.is_child && s.parent_name
                    ? `<span class="status-child-badge ms-1" style="background:${hexToRgba(color,0.15)};color:${color};">${s.parent_name}</span>`
                    : '';
                html += `
                    <div class="col-xl-2 col-lg-3 col-md-4 col-sm-6">
                        <div class="status-card card" style="border-top:3px solid ${color};">
                            <div class="card-body p-3">
                                <div class="d-flex align-items-start justify-content-between mb-2">
                                    <div style="max-width:calc(100% - 50px);">
                                        <div class="status-label d-flex align-items-center flex-wrap gap-1">
                                            ${s.name} ${parentBadge}
                                        </div>
                                    </div>
                                    <div class="status-icon" style="background:${bgAlpha};flex-shrink:0;">
                                        <i class="fa fa-circle" style="color:${color};font-size:12px;"></i>
                                    </div>
                                </div>
                                <div class="status-count" style="color:${color};">${s.lead_count}</div>
                                <div class="status-progress-bar mt-2">
                                    <div class="status-progress-fill" style="width:${pct}%;background:${color};"></div>
                                </div>
                                <div class="d-flex justify-content-between mt-1">
                                    <small class="text-muted" style="font-size:10px;">of total</small>
                                    <small style="font-size:10px;font-weight:600;color:${color};">${pct}%</small>
                                </div>
                            </div>
                        </div>
                    </div>`;
            });
            $('#status-cards-container').html(html);
            $('#status-count-badge').text(statuses.length + ' Status' + (statuses.length !== 1 ? 'es' : ''));
        }

        function showStatusError() {
            $('#statusMainChartLoading').hide();
            $('#status-legend-strip').html('<span class="text-danger">Error loading status data.</span>');
            $('#status-cards-container').html('<div class="col-12 text-center py-4"><p class="text-danger">Error loading status data</p></div>');
        }
        </script>
    @endpush
@endsection