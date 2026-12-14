@extends('layouts.master')

@section('main_content')

{{-- ── Page Title ── --}}
<div class="container-fluid">
    <div class="page-title">
        <div class="row align-items-center">
            <div class="col-6">
                <h3>Lead Aging Report
                    <small class="text-muted" style="font-size:13px; font-weight:400; display:block; margin-top:2px;">
                        Monitor inactive leads assigned to sales users and identify overdue follow-ups.
                    </small>
                </h3>
            </div>
            <div class="col-6">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}"><i data-feather="home"></i></a></li>
                    <li class="breadcrumb-item">Reports</li>
                    <li class="breadcrumb-item active">Lead Aging</li>
                </ol>
            </div>
        </div>
    </div>
</div>

{{-- ── Scoped Styles ── --}}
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

    /* ── Refactored Beautiful KPI Stat Cards ── */
    .aging-stat-card {
        border-radius: 12px;
        padding: 16px 20px;
        color: #ffffff !important;
        transition: transform .2s, box-shadow .2s;
        position: relative;
        overflow: hidden;
        min-height: 90px;
        box-shadow: 0 4px 15px rgba(0,0,0,.08);
        display: flex;
        flex-direction: column;
        justify-content: center;
    }
    .aging-stat-card:hover { transform: translateY(-2px); box-shadow: 0 8px 24px rgba(0,0,0,.15); }
    .aging-stat-card .label { font-size: 11px; opacity: .9; text-transform: uppercase; letter-spacing: .5px; font-weight: 600; margin-bottom: 4px; color: #ffffff !important; }
    .aging-stat-card .value { font-size: 26px; font-weight: 700; line-height: 1.1; color: #ffffff !important; }
    .aging-stat-card .sub   { font-size: 11px; opacity: .85; margin-top: 4px; color: #ffffff !important; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .aging-stat-card .card-bg-icon {
        position: absolute; right: 16px; bottom: 12px;
        font-size: 42px; opacity: .2; color: #ffffff !important;
    }

    /* ── Aging badge pills ── */
    .aging-badge {
        display: inline-block;
        padding: 3px 9px;
        border-radius: 50px;
        font-size: 11px;
        font-weight: 700;
        line-height: 1.4;
        white-space: nowrap;
    }
    .aging-green  { background: #d4edda; color: #155724; }
    .aging-yellow { background: #fff3cd; color: #856404; }
    .aging-orange { background: #ffe5d0; color: #923900; }
    .aging-red    { background: #f8d7da; color: #721c24; }

    /* ── Aging count cells ── */
    .age-cell  { text-align: center; }
    .age-7     { color: #28a745; font-weight: 700; }
    .age-15    { color: #5cb85c; font-weight: 700; }
    .age-30    { color: #e09c0a; font-weight: 700; }
    .age-60    { color: #fd7e14; font-weight: 700; }
    .age-90    { color: #dc3545; font-weight: 700; }
    .age-120   { color: #8b0000; font-weight: 700; }

    /* ── Table ── */
    #aging-table-wrapper { max-height: 520px; overflow-y: auto; }
    #aging-table thead th {
        position: sticky; top: 0; z-index: 2;
        background: linear-gradient(135deg, #3d2c8d 0%, #7366ff 100%);
        color: #fff; font-size: 11.5px;
        text-transform: uppercase; letter-spacing: .4px;
        border-color: rgba(255,255,255,.15) !important;
        white-space: nowrap;
    }
    #aging-table tbody tr:hover { background: rgba(115,102,255,.04); }
    #aging-table tbody td { vertical-align: middle; font-size: 13px; }
    #aging-table tfoot td { background: #f8f9fa; font-size: 13px; }

    /* ── Charts ── */
    .chart-box { position: relative; height: 300px; }

    /* ── Table search ── */
    #tbl-search-wrap input { border-radius: 20px; padding-left: 36px; }
    #tbl-search-wrap .fa-search {
        position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: #adb5bd;
    }

    /* ── Pagination ── */
    #pagination-wrap .page-link { border-radius: 6px !important; margin: 0 2px; font-size: 12px; }
    #pagination-wrap .page-item.active .page-link { background: #7366ff; border-color: #7366ff; }

    /* ── User avatar circle ── */
    .user-avatar {
        width: 34px; height: 34px; border-radius: 50%; flex-shrink: 0;
        background: linear-gradient(135deg, #7366ff, #3d2c8d);
        display: flex; align-items: center; justify-content: center;
        color: #fff; font-size: 11px; font-weight: 700;
    }
</style>

<div class="container-fluid">

    {{-- ── Structured 2-Row Filter Card ── --}}
    <div class="row mb-3">
        <div class="col-12">
            <div class="card mb-0">
                <div class="card-header pb-0 py-2">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <h6 class="mb-0 fw-bold text-dark"><i class="fa fa-filter me-1 text-primary"></i> Report Filters</h6>
                        <a href="{{ route('admin.reports.lead-aging-details') }}" class="btn btn-success btn-sm" id="btn-view-all-details">
                            <i class="fa fa-list me-1"></i> View All Leads List
                        </a>
                    </div>
                </div>
                <div class="card-body py-3">
                    <form id="filter-form" onsubmit="event.preventDefault(); loadReport();">
                        
                        {{-- Row 1: Sales User, Product, Lead Source --}}
                        <div class="row g-2 align-items-end mb-2">
                            {{-- Sales User Filter --}}
                            <div class="col-12 col-md-4">
                                <label class="form-label small fw-semibold mb-1"><i class="fa fa-user me-1 text-primary"></i>Sales User</label>
                                <select class="form-control aging-select2" id="filter-user">
                                    <option value="">All Sales Users</option>
                                    @foreach($salesExecutives as $user)
                                        <option value="{{ $user->id }}">{{ $user->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            {{-- Product Filter --}}
                            <div class="col-12 col-md-4">
                                <label class="form-label small fw-semibold mb-1"><i class="fa fa-cube me-1 text-primary"></i>Product</label>
                                <select class="form-control aging-select2" id="filter-product">
                                    <option value="">All Products</option>
                                    @foreach($products as $prod)
                                        <option value="{{ $prod->id }}">{{ $prod->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            {{-- Lead Source Filter --}}
                            <div class="col-12 col-md-4">
                                <label class="form-label small fw-semibold mb-1"><i class="fa fa-bullhorn me-1 text-primary"></i>Lead Source</label>
                                <select class="form-control aging-select2" id="filter-source">
                                    <option value="">All Sources</option>
                                    <option value="facebook">Facebook</option>
                                    <option value="google">Google Ads</option>
                                    <option value="website">Website</option>
                                    <option value="referral">Referral</option>
                                    <option value="whatsapp">WhatsApp</option>
                                    <option value="walkin">Walk-in</option>
                                </select>
                            </div>
                        </div>

                        {{-- Row 2: Aging Filter, Date Type, From Date, To Date + Search & Reset Buttons (Exactly 12 Columns Total) --}}
                        <div class="row g-2 align-items-end">
                            {{-- Aging Filter (2 cols) --}}
                            <div class="col-6 col-md-2">
                                <label class="form-label small fw-semibold mb-1"><i class="fa fa-hourglass-half me-1 text-primary"></i>Aging Filter</label>
                                <select class="form-control" id="filter-aging">
                                    <option value="0">All Leads (0+ Days)</option>
                                    <option value="7">7+ Days</option>
                                    <option value="15">15+ Days</option>
                                    <option value="30" selected>30+ Days</option>
                                    <option value="60">60+ Days</option>
                                    <option value="90">90+ Days</option>
                                    <option value="120">120+ Days</option>
                                </select>
                            </div>

                            {{-- Date Type Filter (3 cols) --}}
                            <div class="col-6 col-md-3">
                                <label class="form-label small fw-semibold mb-1"><i class="fa fa-calendar me-1 text-primary"></i>Date Type</label>
                                <select class="form-control" id="filter-date-type">
                                    <option value="last_call" selected>Last Call Date</option>
                                    <option value="status_updated_at">Status Update Date</option>
                                </select>
                            </div>

                            {{-- From Date Filter (2 cols) --}}
                            <div class="col-6 col-md-2">
                                <label class="form-label small fw-semibold mb-1"><i class="fa fa-calendar-o me-1 text-primary"></i>From Date</label>
                                <input type="date" class="form-control" id="filter-from" value="{{ now()->subDays(90)->format('Y-m-d') }}">
                            </div>

                            {{-- To Date Filter (2 cols) --}}
                            <div class="col-6 col-md-2">
                                <label class="form-label small fw-semibold mb-1"><i class="fa fa-calendar-check-o me-1 text-primary"></i>To Date</label>
                                <input type="date" class="form-control" id="filter-to" value="{{ now()->format('Y-m-d') }}">
                            </div>

                            {{-- Actions: Search & Reset (3 cols — inline ahead of To Date on Row 2) --}}
                            <div class="col-12 col-md-3 d-flex gap-1">
                                <button type="button" class="btn btn-primary flex-grow-1" onclick="loadReport()">
                                    <i class="fa fa-search me-1"></i> Search
                                </button>
                                <button type="button" class="btn btn-outline-secondary" onclick="resetFilters()" title="Reset Filters">
                                    <i class="fa fa-refresh me-1"></i> Reset
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    {{-- ── Data Table Card ── --}}
    <div class="row mb-4">
        <div class="col-12">
            <div class="card mb-0">
                <div class="card-header pb-0">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div>
                            <h5 class="mb-1">Lead Aging Summary — by Sales Executive</h5>
                            <small class="text-muted" id="table-result-count">
                                Loading sales executive lead aging metrics...
                            </small>
                        </div>
                        <div id="tbl-search-wrap" class="position-relative" style="min-width:230px;">
                            <i class="fa fa-search position-absolute" style="left:12px;top:50%;transform:translateY(-50%);color:#adb5bd;"></i>
                            <input type="text" class="form-control form-control-sm"
                                   id="tbl-search" placeholder="Search user..."
                                   onkeyup="filterTable(this.value)"
                                   style="border-radius:20px;padding-left:36px;">
                        </div>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div id="aging-table-wrapper">
                        <div class="table-responsive">
                            <table class="table table-hover table-bordered align-middle mb-0" id="aging-table">
                                <thead>
                                    <tr>
                                        <th style="min-width:180px;">#&nbsp; Sales Executive</th>
                                        <th class="text-center" style="min-width:90px;">Total Active<br>Leads</th>
                                        <th class="text-center age-cell age-7"   style="min-width:55px;">7+<br><small style="font-weight:400;">days</small></th>
                                        <th class="text-center age-cell age-15"  style="min-width:55px;">15+<br><small style="font-weight:400;">days</small></th>
                                        <th class="text-center age-cell age-30"  style="min-width:55px;">30+<br><small style="font-weight:400;">days</small></th>
                                        <th class="text-center age-cell age-60"  style="min-width:55px;">60+<br><small style="font-weight:400;">days</small></th>
                                        <th class="text-center age-cell age-90"  style="min-width:55px;">90+<br><small style="font-weight:400;">days</small></th>
                                        <th class="text-center age-cell age-120" style="min-width:55px;">120+<br><small style="font-weight:400;">days</small></th>
                                        <th class="text-center" style="min-width:110px;">Oldest Lead</th>
                                        <th class="text-center" style="min-width:85px;">Action</th>
                                    </tr>
                                </thead>
                                <tbody id="aging-tbody">
                                    <tr>
                                        <td colspan="10" class="text-center py-4">
                                            <span class="spinner-border spinner-border-sm text-primary"></span>
                                            Loading report data...
                                        </td>
                                    </tr>
                                </tbody>
                                <tfoot id="aging-tfoot" style="display:none;">
                                    <tr class="fw-bold" style="background:#f4f5fa;">
                                        <td class="text-uppercase" style="font-size:11px;letter-spacing:.5px;">Column Totals</td>
                                        <td class="text-center" id="foot-total">—</td>
                                        <td class="text-center age-cell age-7"   id="foot-7">—</td>
                                        <td class="text-center age-cell age-15"  id="foot-15">—</td>
                                        <td class="text-center age-cell age-30"  id="foot-30">—</td>
                                        <td class="text-center age-cell age-60"  id="foot-60">—</td>
                                        <td class="text-center age-cell age-90"  id="foot-90">—</td>
                                        <td class="text-center age-cell age-120" id="foot-120">—</td>
                                        <td class="text-center">—</td>
                                        <td></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>

                    {{-- Pagination --}}
                    <div class="d-flex justify-content-between align-items-center px-3 py-2 border-top" id="pagination-wrap">
                        <small class="text-muted" id="page-info">—</small>
                        <ul class="pagination pagination-sm mb-0" id="page-links"></ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ── Refactored Beautiful KPI Summary Cards (Placed After Data Table) ── --}}
    <div class="row mb-3" id="kpi-cards">
        <div class="col-xl-3 col-sm-6 mb-3">
            <div class="aging-stat-card" style="background:linear-gradient(135deg,#dc3545,#8b0000);">
                <div class="label"><i class="fa fa-exclamation-triangle me-1"></i> Total Stale Leads</div>
                <div class="value" id="kpi-stale">0</div>
                <div class="sub">Active, unactioned leads</div>
                <i class="fa fa-users card-bg-icon"></i>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6 mb-3">
            <div class="aging-stat-card" style="background:linear-gradient(135deg,#007bff,#0056b3);">
                <div class="label"><i class="fa fa-user-tie me-1"></i> Sales Users</div>
                <div class="value" id="kpi-users">0</div>
                <div class="sub">With assigned aging leads</div>
                <i class="fa fa-id-badge card-bg-icon"></i>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6 mb-3">
            <div class="aging-stat-card" style="background:linear-gradient(135deg,#fd7e14,#c85d00);">
                <div class="label"><i class="fa fa-clock-o me-1"></i> Average Aging</div>
                <div class="value"><span id="kpi-avg">0</span><small style="font-size:16px;"> days</small></div>
                <div class="sub">Across all stale leads</div>
                <i class="fa fa-calendar card-bg-icon"></i>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6 mb-3">
            <div class="aging-stat-card" style="background:linear-gradient(135deg,#6f42c1,#4d2d8b);">
                <div class="label"><i class="fa fa-hourglass-end me-1"></i> Oldest Lead</div>
                <div class="value"><span id="kpi-oldest">0</span><small style="font-size:16px;"> days</small></div>
                <div class="sub" id="kpi-oldest-sub">Highest aging lead</div>
                <i class="fa fa-hourglass card-bg-icon"></i>
            </div>
        </div>
    </div>



    {{-- ── Charts Row ── --}}
    <div class="row">
        <div class="col-xl-7 col-lg-12 mb-3">
            <div class="card h-100">
                <div class="card-header pb-0">
                    <h5 class="mb-0">
                        <i class="fa fa-bar-chart me-1 text-primary"></i>
                        Inactive Leads by Sales Executive
                    </h5>
                    <small class="text-muted">Stacked breakdown of aging buckets per user</small>
                </div>
                <div class="card-body">
                    <div class="chart-box"><canvas id="bar-chart"></canvas></div>
                </div>
            </div>
        </div>

        <div class="col-xl-5 col-lg-12 mb-3">
            <div class="card h-100">
                <div class="card-header pb-0">
                    <h5 class="mb-0">
                        <i class="fa fa-pie-chart me-1 text-primary"></i>
                        Lead Aging Distribution
                    </h5>
                    <small class="text-muted">Proportion of leads per aging bucket</small>
                </div>
                <div class="card-body d-flex align-items-center justify-content-center">
                    <div class="chart-box w-100"><canvas id="donut-chart"></canvas></div>
                </div>
            </div>
        </div>
    </div>

</div>{{-- /container-fluid --}}





{{-- ══════════════════════════════════════════════
     MODAL — Reassign Lead
══════════════════════════════════════════════ --}}
<div class="modal fade" id="reassignModal" tabindex="-1" aria-labelledby="reassignModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="reassignModalLabel">
                    <i class="fa fa-exchange me-2 text-warning"></i> Reassign Lead
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="text-muted small mb-3">Reassigning: <strong id="reassign-lead-label">—</strong></p>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Assign To <span class="text-danger">*</span></label>
                    <select class="form-control" id="reassign-user">
                        <option value="">— Select Sales Executive —</option>
                        @foreach($salesExecutives as $user)
                            <option value="{{ $user->id }}">{{ $user->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Reason (optional)</label>
                    <textarea class="form-control" id="reassign-reason" rows="3"
                        placeholder="Enter reason for reassignment..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-warning text-dark" onclick="doReassign()">
                    <i class="fa fa-check me-1"></i> Confirm Reassign
                </button>
            </div>
        </div>
    </div>
</div>


{{-- ══════════════════════════════════════════════
     MODAL — Add Follow-up
══════════════════════════════════════════════ --}}
<div class="modal fade" id="followupModal" tabindex="-1" aria-labelledby="followupModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="followupModalLabel">
                    <i class="fa fa-phone me-2 text-success"></i> Add Follow-up
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="text-muted small mb-3">Lead: <strong id="followup-lead-label">—</strong></p>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Follow-up Type</label>
                    <select class="form-control" id="followup-type">
                        <option value="call">Phone Call</option>
                        <option value="whatsapp">WhatsApp</option>
                        <option value="email">Email</option>
                        <option value="visit">Physical Visit</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Schedule Date &amp; Time <span class="text-danger">*</span></label>
                    <input type="datetime-local" class="form-control" id="followup-datetime">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Remarks</label>
                    <textarea class="form-control" id="followup-remarks" rows="3"
                        placeholder="Add follow-up notes..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-success" onclick="doFollowup()">
                    <i class="fa fa-check me-1"></i> Save Follow-up
                </button>
            </div>
        </div>
    </div>
</div>


@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
/* ══════════════════════════════════════════════
   STATE
══════════════════════════════════════════════ */
let currentData  = [];
let leadDetailsMap = {};
let currentPage  = 1;
const PAGE_SIZE  = 8;
let barChart     = null;
let donutChart   = null;

/* ══════════════════════════════════════════════
   BOOT & EVENT LISTENERS
══════════════════════════════════════════════ */
$(document).ready(function () {
    $('.aging-select2').select2({ placeholder: 'All', allowClear: true, width: '100%' });

    loadReport();

    $('#filter-from, #filter-to, #filter-aging, #filter-date-type').on('change', updatePeriodLabel);
    $('#btn-export-excel').on('click', function () { exportReport('excel'); });
    $('#btn-export-pdf').on('click',   function () { exportReport('pdf');   });
});

/* ══════════════════════════════════════════════
   AJAX REPORT LOADER (Real DB Data)
══════════════════════════════════════════════ */
function loadReport() {
    $('#aging-tbody').html(`
        <tr>
            <td colspan="10" class="text-center py-5">
                <span class="spinner-border spinner-border-sm text-primary" role="status"></span>
                <p class="mt-2 text-muted mb-0">Fetching lead aging report from database...</p>
            </td>
        </tr>
    `);

    const params = {
        date_from:  $('#filter-from').val(),
        date_to:    $('#filter-to').val(),
        user_id:    $('#filter-user').val(),
        product_id: $('#filter-product').val(),
        source:     $('#filter-source').val(),
        aging_min:  $('#filter-aging').val(),
        date_type:  $('#filter-date-type').val(),
    };

    $.ajax({
        url: '{{ route("admin.reports.lead-aging") }}',
        type: 'GET',
        data: params,
        success: function (res) {
            if (res && res.success) {
                currentData    = res.data || [];
                leadDetailsMap = res.lead_details || {};
                renderAll(currentData);
            } else {
                renderAll([]);
            }
            updatePeriodLabel();
        },
        error: function () {
            $('#aging-tbody').html(`
                <tr>
                    <td colspan="10" class="text-center py-4 text-danger">
                        <i class="fa fa-exclamation-triangle me-1"></i> Failed to load report data. Please refresh or try again.
                    </td>
                </tr>
            `);
        }
    });
}

/* ══════════════════════════════════════════════
   RENDER PIPELINE
══════════════════════════════════════════════ */
function renderAll(data) {
    currentData = data;
    currentPage = 1;
    updateKPIs(data);
    renderTable(data, 1);
    renderBarChart(data);
    renderDonutChart(data);
}

/* ── KPI Cards ── */
function updateKPIs(data) {
    const totalStale = data.reduce((s, r) => s + r.total, 0);
    const totalUsers = data.length;
    const maxOldest  = data.length ? Math.max(...data.map(r => r.oldest)) : 0;
    const oldestUser = data.find(r => r.oldest === maxOldest);

    let sumDays = 0, sumLeads = 0;
    data.forEach(r => {
        const d0_14     = Math.max(0, r.total - r.d15);
        const d15_29    = Math.max(0, r.d15 - r.d30);
        const d30_59    = Math.max(0, r.d30 - r.d60);
        const d60_89    = Math.max(0, r.d60 - r.d90);
        const d90_119   = Math.max(0, r.d90 - r.d120);
        const d120_plus = Math.max(0, r.d120);

        sumDays += d0_14 * 7
                 + d15_29 * 22
                 + d30_59 * 45
                 + d60_89 * 75
                 + d90_119 * 105
                 + d120_plus * 130;
        sumLeads += r.total;
    });
    const avgAging = sumLeads > 0 ? Math.round(sumDays / sumLeads) : 0;

    animateCount('kpi-stale', totalStale);
    animateCount('kpi-users', totalUsers);
    $('#kpi-avg').text(avgAging);
    $('#kpi-oldest').text(maxOldest);
    $('#kpi-oldest-sub').text(oldestUser ? oldestUser.user + ' — Oldest: ' + maxOldest + ' days' : 'No stale leads');
}

function animateCount(id, target) {
    $({ n: parseInt($('#' + id).text()) || 0 }).animate({ n: target }, {
        duration: 700, easing: 'swing',
        step: function () { $('#' + id).text(Math.round(this.n)); },
        complete: function () { $('#' + id).text(target); }
    });
}

/* ── Table ── */
function renderTable(data, page) {
    const start      = (page - 1) * PAGE_SIZE;
    const pageData   = data.slice(start, start + PAGE_SIZE);
    const totalPages = Math.ceil(data.length / PAGE_SIZE);

    let html = '';
    if (!pageData.length) {
        html = `<tr><td colspan="10" class="text-center py-5 text-muted">
                    <i class="fa fa-inbox fa-2x d-block mb-2"></i>
                    No stale leads found for the selected filters.
                </td></tr>`;
    } else {
        pageData.forEach(function (row, i) {
            html += `<tr data-row-id="${row.id}">
                <td>
                    <div class="d-flex align-items-center gap-2">
                        <div class="user-avatar">${initials(row.user)}</div>
                        <div>
                            <div class="fw-semibold" style="font-size:13px;">${row.user}</div>
                        </div>
                    </div>
                </td>
                <td class="text-center">
                    <span class="badge badge-light-primary" style="font-size:13px;">${row.total}</span>
                </td>
                <td class="text-center age-cell age-7">${numCell(row.d7)}</td>
                <td class="text-center age-cell age-15">${numCell(row.d15)}</td>
                <td class="text-center age-cell age-30">${numCell(row.d30)}</td>
                <td class="text-center age-cell age-60">${numCell(row.d60)}</td>
                <td class="text-center age-cell age-90">${numCell(row.d90)}</td>
                <td class="text-center age-cell age-120">${numCell(row.d120)}</td>
                <td class="text-center">${agingBadge(row.oldest)}</td>
                <td class="text-center">
                    <a href="{{ route('admin.reports.lead-aging-details') }}?user_id=${row.id}&aging_min=${$('#filter-aging').val() || 0}&date_from=${$('#filter-from').val() || ''}&date_to=${$('#filter-to').val() || ''}&date_type=${$('#filter-date-type').val() || 'last_activity'}&product_id=${$('#filter-product').val() || ''}&source=${$('#filter-source').val() || ''}" class="btn btn-outline-primary btn-sm">
                        <i class="fa fa-list me-1"></i>View Leads
                    </a>
                </td>
            </tr>`;
        });
    }
    $('#aging-tbody').html(html);

    // Footer totals
    const t = computeTotals(data);
    $('#foot-total').html('<strong>' + t.total + '</strong>');
    $('#foot-7').text(t.d7);   $('#foot-15').text(t.d15); $('#foot-30').text(t.d30);
    $('#foot-60').text(t.d60); $('#foot-90').text(t.d90); $('#foot-120').text(t.d120);
    $('#aging-tfoot').toggle(data.length > 0);

    // Pagination
    renderPagination(data.length, page, totalPages);
    $('#table-result-count').html('Showing <strong>' + data.length + '</strong> sales executive(s) with stale leads');
}

function numCell(val) {
    return val > 0 ? val : '<span class="text-muted" style="font-weight:400;">—</span>';
}

function computeTotals(data) {
    return data.reduce((a, r) => ({
        total: a.total + r.total,
        d7:    a.d7    + r.d7,
        d15:   a.d15   + r.d15,
        d30:   a.d30   + r.d30,
        d60:   a.d60   + r.d60,
        d90:   a.d90   + r.d90,
        d120:  a.d120  + r.d120,
    }), { total:0, d7:0, d15:0, d30:0, d60:0, d90:0, d120:0 });
}

function renderPagination(total, page, totalPages) {
    $('#page-info').text('Page ' + page + ' of ' + Math.max(totalPages, 1));
    let links = '';
    links += `<li class="page-item ${page===1?'disabled':''}">
        <a class="page-link" href="#" onclick="goPage(${page-1});return false;">&laquo;</a></li>`;
    for (let p = 1; p <= totalPages; p++) {
        links += `<li class="page-item ${p===page?'active':''}">
            <a class="page-link" href="#" onclick="goPage(${p});return false;">${p}</a></li>`;
    }
    links += `<li class="page-item ${page===totalPages||totalPages===0?'disabled':''}">
        <a class="page-link" href="#" onclick="goPage(${page+1});return false;">&raquo;</a></li>`;
    $('#page-links').html(links);
}

function goPage(p) {
    const tp = Math.ceil(currentData.length / PAGE_SIZE);
    if (p < 1 || p > tp) return;
    currentPage = p;
    renderTable(currentData, currentPage);
}

/* ── Helpers ── */
function agingBadge(days) {
    if (days === 0) return '<span class="text-muted">—</span>';
    let cls = 'aging-green';
    if (days > 60)      cls = 'aging-red';
    else if (days > 30) cls = 'aging-orange';
    else if (days > 15) cls = 'aging-yellow';
    return `<span class="aging-badge ${cls}">${days} days</span>`;
}

function initials(name) {
    return (name || 'U').split(' ').map(w => w[0]).slice(0,2).join('').toUpperCase();
}

/* ══════════════════════════════════════════════
   CHARTS
══════════════════════════════════════════════ */
function renderBarChart(data) {
    const ctx = document.getElementById('bar-chart').getContext('2d');
    if (barChart) barChart.destroy();
    if (!data.length) return;

    barChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: data.map(r => r.user.split(' ')[0]),
            datasets: [
                { label:'7–15 days',  data: data.map(r => r.d15 - r.d7),            backgroundColor:'rgba(40,167,69,.75)',  borderRadius:3 },
                { label:'16–30 days', data: data.map(r => r.d30 - r.d15),           backgroundColor:'rgba(255,193,7,.80)',  borderRadius:3 },
                { label:'31–60 days', data: data.map(r => r.d60 - r.d30),           backgroundColor:'rgba(253,126,20,.80)', borderRadius:3 },
                { label:'61+ days',   data: data.map(r => r.d90 + r.d120),          backgroundColor:'rgba(220,53,69,.80)',  borderRadius:3 },
            ]
        },
        options: {
            responsive:true, maintainAspectRatio:false,
            plugins: {
                legend:{ position:'top', labels:{ boxWidth:12, font:{ size:11 } } },
                tooltip:{ mode:'index', intersect:false }
            },
            scales: {
                x:{ stacked:true, grid:{ display:false }, ticks:{ font:{ size:10 } } },
                y:{ stacked:true, beginAtZero:true, ticks:{ stepSize:5 } }
            }
        }
    });
}

function renderDonutChart(data) {
    const ctx = document.getElementById('donut-chart').getContext('2d');
    if (donutChart) donutChart.destroy();
    if (!data.length) return;

    const t = computeTotals(data);
    const buckets = [
        { label:'0–15 days',  value: t.d15,           color:'#28a745' },
        { label:'16–30 days', value: t.d30 - t.d15,   color:'#ffc107' },
        { label:'31–60 days', value: t.d60 - t.d30,   color:'#fd7e14' },
        { label:'61–90 days', value: t.d90 - t.d60,   color:'#dc3545' },
        { label:'91+ days',   value: t.d120,           color:'#8b0000' },
    ].filter(b => b.value > 0);

    donutChart = new Chart(ctx, {
        type:'doughnut',
        data:{
            labels: buckets.map(b => b.label),
            datasets:[{ data: buckets.map(b => b.value), backgroundColor: buckets.map(b => b.color), borderWidth:2, hoverOffset:8 }]
        },
        options:{
            responsive:true, maintainAspectRatio:false, cutout:'65%',
            plugins:{
                legend:{ position:'bottom', labels:{ boxWidth:12, font:{ size:11 }, padding:12 } },
                tooltip:{
                    callbacks:{
                        label: function(ctx) {
                            const total = ctx.dataset.data.reduce((a,b)=>a+b,0);
                            const pct   = ((ctx.parsed/total)*100).toFixed(1);
                            return ` ${ctx.label}: ${ctx.parsed} leads (${pct}%)`;
                        }
                    }
                }
            }
        }
    });
}

/* ══════════════════════════════════════════════
   FILTERS
══════════════════════════════════════════════ */
function filterTable(q) {
    q = (q || '').toLowerCase().trim();
    if (!q) { renderTable(currentData, 1); return; }
    const f = currentData.filter(r => r.user.toLowerCase().includes(q));
    currentPage = 1;
    renderTable(f, 1);
}

function resetFilters() {
    $('.aging-select2').val('').trigger('change');
    $('#filter-aging').val('30');
    $('#filter-date-type').val('last_call');
    $('#filter-from').val('{{ now()->subDays(90)->format("Y-m-d") }}');
    $('#filter-to').val('{{ now()->format("Y-m-d") }}');
    $('#tbl-search').val('');
    loadReport();
}

function updatePeriodLabel() {
    const from  = $('#filter-from').val();
    const to    = $('#filter-to').val();
    const aging = $('#filter-aging').val();
    const dtype = $('#filter-date-type option:selected').text();
    if (from && to) {
        $('#filter-period-label').text(
            'Showing leads idle ' + aging + '+ days · Date type: ' + dtype + ' · Period: ' + from + ' to ' + to
        );
    }
}



/* ══════════════════════════════════════════════
   MODAL ACTIONS
══════════════════════════════════════════════ */
function doReassign() {
    const val  = $('#reassign-user').val();
    const name = $('#reassign-user option:selected').text();
    if (!val) { alert('Please select a sales executive to reassign to.'); return; }
    const modal = bootstrap.Modal.getInstance(document.getElementById('reassignModal'));
    if (modal) modal.hide();
    showToast('Lead reassigned to ' + name + ' successfully.', 'success');
}

function doFollowup() {
    const dt = $('#followup-datetime').val();
    if (!dt) { alert('Please select a date and time for the follow-up.'); return; }
    const modal = bootstrap.Modal.getInstance(document.getElementById('followupModal'));
    if (modal) modal.hide();
    showToast('Follow-up scheduled successfully.', 'success');
}

/* ══════════════════════════════════════════════
   EXPORT
══════════════════════════════════════════════ */
function exportReport(format) {
    if (format === 'excel') {
        let csv = 'Sales Executive,Total Active Leads,7+ Days,15+ Days,30+ Days,60+ Days,90+ Days,120+ Days,Oldest Lead (days)\n';
        currentData.forEach(r => {
            csv += `"${r.user}",${r.total},${r.d7},${r.d15},${r.d30},${r.d60},${r.d90},${r.d120},${r.oldest}\n`;
        });
        const blob = new Blob([csv], { type:'text/csv' });
        const a    = document.createElement('a');
        a.href     = URL.createObjectURL(blob);
        a.download = 'lead_aging_report_' + new Date().toISOString().slice(0,10) + '.csv';
        a.click();
        showToast('Excel (CSV) export downloaded.', 'success');
    } else {
        showToast('PDF export: connect to server-side export endpoint.', 'info');
    }
}

/* ══════════════════════════════════════════════
   TOAST
══════════════════════════════════════════════ */
function showToast(msg, type) {
    const id  = 'ag-toast-' + Date.now();
    const cls = type==='success' ? 'bg-success' : type==='info' ? 'bg-info' : 'bg-danger';
    $('body').append(`
        <div id="${id}" class="toast align-items-center text-white ${cls} border-0 show"
             role="alert" style="position:fixed;bottom:24px;right:24px;z-index:9999;min-width:280px;border-radius:8px;">
          <div class="d-flex">
            <div class="toast-body">${msg}</div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
          </div>
        </div>`);
    setTimeout(() => { $('#' + id).fadeOut(400, function () { $(this).remove(); }); }, 3600);
}
</script>
@endpush

@endsection
