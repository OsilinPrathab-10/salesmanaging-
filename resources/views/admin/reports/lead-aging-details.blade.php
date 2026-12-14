@extends('layouts.master')

@section('main_content')

{{-- ── Page Title & Actions ── --}}
<div class="container-fluid">
    <div class="page-title">
        <div class="row align-items-center">
            <div class="col-6">
                <h3>Lead Aging Details
                    <small class="text-muted" style="font-size:13px; font-weight:400; display:block; margin-top:2px;">
                        Detailed list of idle and untouched leads assigned to sales staff.
                    </small>
                </h3>
            </div>
            <div class="col-6 text-end">
                <a href="{{ route('admin.reports.lead-aging') }}" class="btn btn-outline-primary me-2">
                    <i class="fa fa-arrow-left me-1"></i> Back to Aging Summary
                </a>
                <ol class="breadcrumb d-inline-flex mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}"><i data-feather="home"></i></a></li>
                    <li class="breadcrumb-item">Reports</li>
                    <li class="breadcrumb-item"><a href="{{ route('admin.reports.lead-aging') }}">Lead Aging</a></li>
                    <li class="breadcrumb-item active">Details</li>
                </ol>
            </div>
        </div>
    </div>
</div>

{{-- ── Scoped Styles ── --}}
<style>
    /* Select2 fixes */
    .select2-container--default .select2-selection--single {
        height: 38px !important; border: 1px solid #ced4da !important;
        border-radius: .25rem !important; padding-top: 2px !important;
    }
    .select2-container--default .select2-selection--single .select2-selection__rendered {
        line-height: 32px !important; padding-left: 14px !important; color: #495057 !important;
    }
    .select2-container--default .select2-selection--single .select2-selection__arrow { height: 34px !important; }
    .select2-container { width: 100% !important; display: block; }

    /* Compact Stat Cards */
    .aging-stat-card {
        border-radius: 8px; padding: 10px 14px; color: #fff;
        transition: transform .2s, box-shadow .2s; position: relative; overflow: hidden;
    }
    .aging-stat-card:hover { transform: translateY(-2px); box-shadow: 0 6px 16px rgba(0,0,0,.15); }
    .aging-stat-card .label { font-size: 10px; opacity: .85; margin-bottom: 2px; text-transform: uppercase; letter-spacing: .5px; }
    .aging-stat-card .value { font-size: 20px; font-weight: 700; line-height: 1.1; }
    .aging-stat-card .sub   { font-size: 10px; opacity: .75; margin-top: 2px; }
    .aging-stat-card .card-bg-icon {
        position: absolute; right: 10px; top: 50%; transform: translateY(-50%);
        font-size: 32px; opacity: .15;
    }

    /* Table styles */
    #details-table-wrapper { max-height: 600px; overflow-y: auto; }
    #details-table thead th {
        position: sticky; top: 0; z-index: 2;
        background: linear-gradient(135deg, #3d2c8d 0%, #7366ff 100%);
        color: #fff; font-size: 11.5px; text-transform: uppercase; letter-spacing: .4px;
        border-color: rgba(255,255,255,.15) !important; white-space: nowrap;
    }
    #details-table tbody tr:hover { background: rgba(115,102,255,.04); }
    #details-table tbody td { vertical-align: middle; font-size: 13px; }

    /* Aging Pills */
    .aging-badge {
        display: inline-block; padding: 3px 10px; border-radius: 50px;
        font-size: 11px; font-weight: 700; line-height: 1.4; white-space: nowrap;
    }
    .aging-green  { background: #d4edda; color: #155724; }
    .aging-yellow { background: #fff3cd; color: #856404; }
    .aging-orange { background: #ffe5d0; color: #923900; }
    .aging-red    { background: #f8d7da; color: #721c24; }

    .user-avatar {
        width: 32px; height: 32px; border-radius: 50%; flex-shrink: 0;
        background: linear-gradient(135deg, #7366ff, #3d2c8d);
        display: flex; align-items: center; justify-content: center;
        color: #fff; font-size: 11px; font-weight: 700;
    }

    /* Pagination controls */
    .pagination .page-link {
        border-radius: 6px !important; margin: 0 2px; font-size: 12px;
    }
    .pagination .page-item.active .page-link {
        background: #7366ff; border-color: #7366ff; color: #fff;
    }
</style>

<div class="container-fluid">

    {{-- ── Compact Summary Stat Cards ── --}}
    <div class="row mb-2">
        <div class="col-xl-3 col-sm-6 mb-2">
            <div class="aging-stat-card" style="background:linear-gradient(135deg,#dc3545,#8b0000);">
                <div class="label"><i class="fa fa-exclamation-triangle me-1"></i> Total Idle Leads</div>
                <div class="value" id="kpi-total">{{ $paginatedLeads->total() }}</div>
                <div class="sub">Matching current filters</div>
                <i class="fa fa-users card-bg-icon"></i>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6 mb-2">
            <div class="aging-stat-card" style="background:linear-gradient(135deg,#007bff,#0056b3);">
                <div class="label"><i class="fa fa-user-tie me-1"></i> Sales Executive</div>
                <div class="value" id="kpi-user-name" style="font-size: 17px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                    {{ $selectedUser ? $selectedUser->name : 'All Executives' }}
                </div>
                <div class="sub" id="kpi-user-sub">{{ $selectedUser ? $selectedUser->email : 'Showing leads across staff' }}</div>
                <i class="fa fa-id-badge card-bg-icon"></i>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6 mb-2">
            <div class="aging-stat-card" style="background:linear-gradient(135deg,#fd7e14,#c85d00);">
                <div class="label"><i class="fa fa-clock-o me-1"></i> Average Idle Time</div>
                <div class="value">
                    <span id="kpi-avg">{{ $avgAging }}</span>
                    <small style="font-size:13px;"> days</small>
                </div>
                <div class="sub">Across selected leads</div>
                <i class="fa fa-calendar card-bg-icon"></i>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6 mb-2">
            <div class="aging-stat-card" style="background:linear-gradient(135deg,#6f42c1,#4d2d8b);">
                <div class="label"><i class="fa fa-hourglass-end me-1"></i> Oldest Lead</div>
                <div class="value">
                    <span id="kpi-oldest">{{ $oldestAging }}</span>
                    <small style="font-size:13px;"> days</small>
                </div>
                <div class="sub">Max days without activity</div>
                <i class="fa fa-hourglass card-bg-icon"></i>
            </div>
        </div>
    </div>

    {{-- ── Filter Card ── --}}
    <div class="row">
        <div class="col-12">
            <div class="card mb-3">
                <div class="card-header pb-0 py-2">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <h6 class="mb-0 fw-bold text-dark"><i class="fa fa-filter me-1 text-primary"></i> Filter Leads</h6>
                        <div class="d-flex gap-2">
                            <button class="btn btn-success btn-sm py-1 px-2" onclick="exportExcel()">
                                <i class="fa fa-file-excel-o me-1"></i> Export CSV
                            </button>
                        </div>
                    </div>
                </div>
                <div class="card-body py-2">
                    <form id="filter-form" method="GET" action="{{ route('admin.reports.lead-aging-details') }}">
                        <input type="hidden" name="page" id="filter-page" value="{{ $paginatedLeads->currentPage() }}">
                        
                        <div class="d-flex flex-wrap gap-2 align-items-end">

                            {{-- Search --}}
                            <div style="flex: 1.2 1 140px; min-width: 130px;">
                                <label class="form-label small fw-semibold mb-1" style="font-size:10px;"><i class="fa fa-search me-1 text-primary"></i>Search Lead</label>
                                <input type="text" class="form-control form-control-sm" name="q" id="filter-q" value="{{ $search }}" style="height:31px; font-size:12px;" placeholder="Name, Phone, Email, ID...">
                            </div>

                            {{-- Sales Executive --}}
                            <div style="flex: 1 1 130px; min-width: 120px;">
                                <label class="form-label small fw-semibold mb-1" style="font-size:10px;"><i class="fa fa-user me-1 text-primary"></i>Sales User</label>
                                <select class="form-control aging-select2" name="user_id" id="filter-user">
                                    <option value="">All Sales Users</option>
                                    @foreach($salesExecutives as $u)
                                        <option value="{{ $u->id }}" {{ $userId == $u->id ? 'selected' : '' }}>{{ $u->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            {{-- Product --}}
                            <div style="flex: 1 1 120px; min-width: 110px;">
                                <label class="form-label small fw-semibold mb-1" style="font-size:10px;"><i class="fa fa-cube me-1 text-primary"></i>Product</label>
                                <select class="form-control aging-select2" name="product_id" id="filter-product">
                                    <option value="">All Products</option>
                                    @foreach($products as $p)
                                        <option value="{{ $p->id }}" {{ $productId == $p->id ? 'selected' : '' }}>{{ $p->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            {{-- Lead Status --}}
                            <div style="flex: 1 1 120px; min-width: 110px;">
                                <label class="form-label small fw-semibold mb-1" style="font-size:10px;"><i class="fa fa-tag me-1 text-primary"></i>Status</label>
                                <select class="form-control aging-select2" name="status_id" id="filter-status">
                                    <option value="">All Statuses</option>
                                    @foreach($leadStatuses as $st)
                                        <option value="{{ $st->id }}" {{ $statusId == $st->id ? 'selected' : '' }}>{{ $st->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            {{-- Lead Source --}}
                            <div style="flex: 1 1 110px; min-width: 100px;">
                                <label class="form-label small fw-semibold mb-1" style="font-size:10px;"><i class="fa fa-bullhorn me-1 text-primary"></i>Source</label>
                                <select class="form-control aging-select2" name="source" id="filter-source">
                                    <option value="">All Sources</option>
                                    @foreach(['facebook' => 'Facebook', 'google' => 'Google Ads', 'website' => 'Website', 'referral' => 'Referral', 'whatsapp' => 'WhatsApp', 'walkin' => 'Walk-in'] as $k => $v)
                                        <option value="{{ $k }}" {{ $source == $k ? 'selected' : '' }}>{{ $v }}</option>
                                    @endforeach
                                </select>
                            </div>

                            {{-- Aging Filter --}}
                            <div style="flex: 1 1 110px; min-width: 100px;">
                                <label class="form-label small fw-semibold mb-1" style="font-size:10px;"><i class="fa fa-hourglass-half me-1 text-primary"></i>Aging</label>
                                <select class="form-control form-control-sm" name="aging_min" id="filter-aging" style="height:31px; font-size:12px;">
                                    <option value="0"   {{ $agingMin == 0 ? 'selected' : '' }}>0+ Days</option>
                                    <option value="7"   {{ $agingMin == 7 ? 'selected' : '' }}>7+ Days</option>
                                    <option value="15"  {{ $agingMin == 15 ? 'selected' : '' }}>15+ Days</option>
                                    <option value="30"  {{ $agingMin == 30 ? 'selected' : '' }}>30+ Days</option>
                                    <option value="60"  {{ $agingMin == 60 ? 'selected' : '' }}>60+ Days</option>
                                    <option value="90"  {{ $agingMin == 90 ? 'selected' : '' }}>90+ Days</option>
                                    <option value="120" {{ $agingMin == 120 ? 'selected' : '' }}>120+ Days</option>
                                </select>
                            </div>

                            {{-- Date Type --}}
                            <div style="flex: 1.2 1 140px; min-width: 130px;">
                                <label class="form-label small fw-semibold mb-1" style="font-size:10px;"><i class="fa fa-calendar me-1 text-primary"></i>Date Type</label>
                                <select class="form-control form-control-sm" name="date_type" id="filter-date-type" style="height:31px; font-size:12px;">
                                    <option value="last_call" {{ $dateType == 'last_call' ? 'selected' : '' }}>Last Call Date</option>
                                    <option value="status_updated_at" {{ $dateType == 'status_updated_at' ? 'selected' : '' }}>Status Update Date</option>
                                </select>
                            </div>

                            {{-- From Date --}}
                            <div style="flex: 1 1 120px; min-width: 110px;">
                                <label class="form-label small fw-semibold mb-1" style="font-size:10px;"><i class="fa fa-calendar-o me-1 text-primary"></i>From</label>
                                <input type="date" class="form-control form-control-sm" name="date_from" id="filter-from" style="height:31px; font-size:12px;" value="{{ $dateFrom->format('Y-m-d') }}">
                            </div>

                            {{-- To Date --}}
                            <div style="flex: 1 1 120px; min-width: 110px;">
                                <label class="form-label small fw-semibold mb-1" style="font-size:10px;"><i class="fa fa-calendar-check-o me-1 text-primary"></i>To</label>
                                <input type="date" class="form-control form-control-sm" name="date_to" id="filter-to" style="height:31px; font-size:12px;" value="{{ $dateTo->format('Y-m-d') }}">
                            </div>

                            {{-- Per Page --}}
                            <div style="flex: 0.8 1 75px; min-width: 65px;">
                                <label class="form-label small fw-semibold mb-1" style="font-size:10px;"><i class="fa fa-list-ol me-1 text-primary"></i>Rows</label>
                                <select class="form-control form-control-sm" name="per_page" id="filter-per-page" style="height:31px; font-size:12px;">
                                    <option value="15"  {{ $perPage == 15 ? 'selected' : '' }}>15</option>
                                    <option value="25"  {{ $perPage == 25 ? 'selected' : '' }}>25</option>
                                    <option value="50"  {{ $perPage == 50 ? 'selected' : '' }}>50</option>
                                    <option value="100" {{ $perPage == 100 ? 'selected' : '' }}>100</option>
                                </select>
                            </div>

                            {{-- Action Buttons --}}
                            <div class="d-flex gap-1 ms-auto align-items-end" style="flex: 0 0 auto;">
                                <button type="submit" class="btn btn-primary btn-sm py-1 px-3" style="height:31px; font-size:12px;">
                                    <i class="fa fa-search me-1"></i> Apply
                                </button>
                                <button type="button" onclick="resetFilters()" class="btn btn-light border btn-sm py-1 px-2" style="height:31px;" title="Reset Filters">
                                    <i class="fa fa-refresh"></i>
                                </button>
                            </div>

                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    {{-- ── Main Table Card ── --}}
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header pb-0">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <h5 class="mb-0"><i class="fa fa-list-alt me-1"></i> Aging Leads List</h5>
                        <span class="text-muted small" id="record-count-label">
                            Showing <strong>{{ $paginatedLeads->firstItem() ?? 0 }}</strong> to <strong>{{ $paginatedLeads->lastItem() ?? 0 }}</strong> of <strong>{{ $paginatedLeads->total() }}</strong> aging lead(s)
                        </span>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive" id="details-table-wrapper">
                        <table class="table table-hover align-middle mb-0" id="details-table">
                            <thead>
                                <tr>
                                    <th>Lead ID</th>
                                    <th>Customer Name</th>
                                    <th>Contact</th>
                                    <th>Assigned Executive</th>
                                    <th>Product</th>
                                    <th>Current Status</th>
                                    <th class="text-center">Last Activity Date</th>
                                    <th class="text-center">Idle Duration</th>
                                    <th class="text-center">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="details-tbody">
                                @forelse($paginatedLeads as $item)
                                    <tr>
                                        <td>
                                            <a href="{{ route('admin.leads.show', $item['id']) }}" class="fw-bold text-primary" style="font-size:13px;">
                                                {{ $item['lead_id'] }}
                                            </a>
                                        </td>
                                        <td>
                                            <div class="fw-semibold">{{ $item['name'] }}</div>
                                            <small class="text-muted">Created: {{ $item['created_at'] }}</small>
                                        </td>
                                        <td>
                                            <div><i class="fa fa-phone text-muted me-1"></i><a href="tel:{{ preg_replace('/\s+/', '', $item['mobile']) }}">{{ $item['mobile'] }}</a></div>
                                            @if($item['email'] !== 'N/A')
                                                <small class="text-muted"><i class="fa fa-envelope-o text-muted me-1"></i>{{ $item['email'] }}</small>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <div class="user-avatar">
                                                    {{ strtoupper(substr($item['assigned_user'], 0, 2)) }}
                                                </div>
                                                <div class="fw-semibold">{{ $item['assigned_user'] }}</div>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge bg-light text-dark border">{{ $item['product'] }}</span>
                                        </td>
                                        <td>
                                            <span class="badge" style="background-color: {{ $item['status_color'] }}; color: #fff;">
                                                {{ $item['status'] }}
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            <span class="text-dark fw-medium">{{ $item['last_activity'] }}</span>
                                        </td>
                                        <td class="text-center">
                                            @php
                                                $days = $item['aging_days'];
                                                $badgeClass = 'aging-green';
                                                if ($days > 60)      $badgeClass = 'aging-red';
                                                elseif ($days > 30)  $badgeClass = 'aging-orange';
                                                elseif ($days > 15)  $badgeClass = 'aging-yellow';
                                            @endphp
                                            <span class="aging-badge {{ $badgeClass }}">
                                                {{ $days }} days idle
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            <a href="{{ route('admin.leads.show', $item['id']) }}" class="tc-action btn btn-outline-primary btn-sm" title="View Details" aria-label="View Details" data-action="view"><i class="fa-solid fa-eye" aria-hidden="true"></i></a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="9" class="text-center py-5 text-muted">
                                            <i class="fa fa-inbox fa-3x d-block mb-3 opacity-50"></i>
                                            <h5>No aging leads found for the selected filters.</h5>
                                            <p class="small text-muted">Try adjusting your date range, sales executive filter, or aging bucket.</p>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- ── AJAX Pagination Footer ── --}}
                <div class="card-footer py-3 bg-light border-top">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div class="text-muted small" id="page-summary">
                            Page <strong>{{ $paginatedLeads->currentPage() }}</strong> of <strong>{{ max($paginatedLeads->lastPage(), 1) }}</strong>
                        </div>
                        <nav id="pagination-container">
                            <ul class="pagination pagination-sm mb-0" id="pagination-links">
                                {{-- Dynamically rendered via JS or Laravel links --}}
                            </ul>
                        </nav>
                    </div>
                </div>

            </div>
        </div>
    </div>

</div>

@push('scripts')
<script>
let searchTimer = null;
const leadShowBaseUrl = "{{ url('admin/leads') }}";

$(document).ready(function() {
    if ($.fn.select2) {
        $('.aging-select2').select2({ placeholder: "Select option", allowClear: true });
        $('.aging-select2').on('change', function() {
            fetchLeadsAjax(1);
        });
    }

    // Filter form submit (AJAX)
    $('#filter-form').on('submit', function(e) {
        e.preventDefault();
        fetchLeadsAjax(1);
    });

    // Inputs change listeners
    $('#filter-aging, #filter-date-type, #filter-from, #filter-to, #filter-per-page').on('change', function() {
        fetchLeadsAjax(1);
    });

    // Search input debounce
    $('#filter-q').on('keyup input', function() {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => {
            fetchLeadsAjax(1);
        }, 350);
    });

    // Initial render of pagination controls
    renderPaginationControls({{ $paginatedLeads->currentPage() }}, {{ max($paginatedLeads->lastPage(), 1) }});
});

function fetchLeadsAjax(page = 1) {
    $('#filter-page').val(page);
    const formData = $('#filter-form').serialize();
    
    // Show spinner in table body
    $('#details-tbody').html(`
        <tr>
            <td colspan="9" class="text-center py-5 text-muted">
                <div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>
                Loading leads...
            </td>
        </tr>
    `);

    $.ajax({
        url: "{{ route('admin.reports.lead-aging-details') }}",
        type: 'GET',
        data: formData,
        dataType: 'json',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        success: function(res) {
            if (res.success) {
                renderTableRows(res.leads);
                updateKpiCards(res);
                renderPaginationControls(res.current_page, res.last_page);
                
                // Update URL without full refresh
                const newUrl = window.location.pathname + '?' + formData;
                window.history.pushState({ path: newUrl }, '', newUrl);
            }
        },
        error: function(err) {
            console.error('Failed to fetch leads', err);
            $('#details-tbody').html(`
                <tr>
                    <td colspan="9" class="text-center py-4 text-danger">
                        <i class="fa fa-exclamation-circle me-1"></i> Failed to load leads. Please try again.
                    </td>
                </tr>
            `);
        }
    });
}

function renderTableRows(leads) {
    if (!leads || leads.length === 0) {
        $('#details-tbody').html(`
            <tr>
                <td colspan="9" class="text-center py-5 text-muted">
                    <i class="fa fa-inbox fa-3x d-block mb-3 opacity-50"></i>
                    <h5>No aging leads found for the selected filters.</h5>
                    <p class="small text-muted">Try adjusting your date range, sales executive filter, or aging bucket.</p>
                </td>
            </tr>
        `);
        return;
    }

    let html = '';
    leads.forEach(item => {
        let badgeClass = 'aging-green';
        if (item.aging_days > 60)      badgeClass = 'aging-red';
        else if (item.aging_days > 30) badgeClass = 'aging-orange';
        else if (item.aging_days > 15) badgeClass = 'aging-yellow';

        const showUrl = `${leadShowBaseUrl}/${item.id}`;
        const userInitials = (item.assigned_user || 'U').substring(0, 2).toUpperCase();

        html += `
            <tr>
                <td>
                    <a href="${showUrl}" class="fw-bold text-primary" style="font-size:13px;">
                        ${item.lead_id}
                    </a>
                </td>
                <td>
                    <div class="fw-semibold">${escapeHtml(item.name)}</div>
                    <small class="text-muted">Created: ${item.created_at}</small>
                </td>
                <td>
                    <div><i class="fa fa-phone text-muted me-1"></i><a href="tel:${item.mobile.replace(/\s+/g,'')}">${item.mobile}</a></div>
                    ${item.email !== 'N/A' ? `<small class="text-muted"><i class="fa fa-envelope-o text-muted me-1"></i>${escapeHtml(item.email)}</small>` : ''}
                </td>
                <td>
                    <div class="d-flex align-items-center gap-2">
                        <div class="user-avatar">${userInitials}</div>
                        <div class="fw-semibold">${escapeHtml(item.assigned_user)}</div>
                    </div>
                </td>
                <td>
                    <span class="badge bg-light text-dark border">${escapeHtml(item.product)}</span>
                </td>
                <td>
                    <span class="badge" style="background-color: ${item.status_color}; color: #fff;">
                        ${escapeHtml(item.status)}
                    </span>
                </td>
                <td class="text-center">
                    <span class="text-dark fw-medium">${item.last_activity}</span>
                </td>
                <td class="text-center">
                    <span class="aging-badge ${badgeClass}">
                        ${item.aging_days} days idle
                    </span>
                </td>
                <td class="text-center">
                    <a href="${showUrl}" class="tc-action btn btn-outline-primary btn-sm" title="View Details" aria-label="View Details" data-action="view"><i class="fa-solid fa-eye" aria-hidden="true"></i></a>
                </td>
            </tr>
        `;
    });

    $('#details-tbody').html(html);
}

function updateKpiCards(res) {
    $('#kpi-total').text(res.total);
    $('#kpi-avg').text(res.avg_aging);
    $('#kpi-oldest').text(res.oldest_aging);

    const selectedUserText = $('#filter-user option:selected').text();
    const userIdVal = $('#filter-user').val();
    if (userIdVal && selectedUserText) {
        $('#kpi-user-name').text(selectedUserText);
        $('#kpi-user-sub').text('Filtered by user');
    } else {
        $('#kpi-user-name').text('All Executives');
        $('#kpi-user-sub').text('Showing leads across staff');
    }

    if (res.total > 0) {
        $('#record-count-label').html(`Showing <strong>${res.from}</strong> to <strong>${res.to}</strong> of <strong>${res.total}</strong> aging lead(s)`);
    } else {
        $('#record-count-label').html(`Showing <strong>0</strong> aging lead(s)`);
    }
}

function renderPaginationControls(currentPage, totalPages) {
    $('#page-summary').html(`Page <strong>${currentPage}</strong> of <strong>${Math.max(totalPages, 1)}</strong>`);
    
    let html = '';
    
    // Previous button
    html += `
        <li class="page-item ${currentPage === 1 ? 'disabled' : ''}">
            <a class="page-link" href="#" onclick="goPage(${currentPage - 1}); return false;" aria-label="Previous">&laquo;</a>
        </li>
    `;

    // Numeric page buttons
    const maxVisible = 5;
    let startPage = Math.max(1, currentPage - Math.floor(maxVisible / 2));
    let endPage = Math.min(totalPages, startPage + maxVisible - 1);

    if (endPage - startPage + 1 < maxVisible) {
        startPage = Math.max(1, endPage - maxVisible + 1);
    }

    if (startPage > 1) {
        html += `<li class="page-item"><a class="page-link" href="#" onclick="goPage(1); return false;">1</a></li>`;
        if (startPage > 2) {
            html += `<li class="page-item disabled"><span class="page-link">...</span></li>`;
        }
    }

    for (let p = startPage; p <= endPage; p++) {
        html += `
            <li class="page-item ${p === currentPage ? 'active' : ''}">
                <a class="page-link" href="#" onclick="goPage(${p}); return false;">${p}</a>
            </li>
        `;
    }

    if (endPage < totalPages) {
        if (endPage < totalPages - 1) {
            html += `<li class="page-item disabled"><span class="page-link">...</span></li>`;
        }
        html += `<li class="page-item"><a class="page-link" href="#" onclick="goPage(${totalPages}); return false;">${totalPages}</a></li>`;
    }

    // Next button
    html += `
        <li class="page-item ${currentPage >= totalPages ? 'disabled' : ''}">
            <a class="page-link" href="#" onclick="goPage(${currentPage + 1}); return false;" aria-label="Next">&raquo;</a>
        </li>
    `;

    $('#pagination-links').html(html);
}

function goPage(p) {
    if (p < 1) return;
    fetchLeadsAjax(p);
}

function resetFilters() {
    $('#filter-q').val('');
    $('.aging-select2').val('').trigger('change');
    $('#filter-aging').val('0');
    $('#filter-date-type').val('last_call');
    $('#filter-from').val('{{ now()->subDays(90)->format("Y-m-d") }}');
    $('#filter-to').val('{{ now()->format("Y-m-d") }}');
    $('#filter-per-page').val('15');
    fetchLeadsAjax(1);
}

function escapeHtml(text) {
    if (!text) return '';
    return text.toString()
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");
}

function exportExcel() {
    const formData = $('#filter-form').serialize();
    $.ajax({
        url: "{{ route('admin.reports.lead-aging-details') }}",
        type: 'GET',
        data: formData + '&per_page=9999',
        dataType: 'json',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        success: function(res) {
            if (res.success && res.all_leads) {
                let csv = 'Lead ID,Customer Name,Phone,Email,Assigned Executive,Product,Status,Last Activity Date,Idle Duration (Days),Created Date\n';
                res.all_leads.forEach(r => {
                    csv += `"${r.lead_id}","${r.name}","${r.mobile}","${r.email}","${r.assigned_user}","${r.product}","${r.status}","${r.last_activity}",${r.aging_days},"${r.created_at}"\n`;
                });
                const blob = new Blob([csv], { type: 'text/csv' });
                const a = document.createElement('a');
                a.href = URL.createObjectURL(blob);
                a.download = 'lead_aging_details_' + new Date().toISOString().slice(0,10) + '.csv';
                a.click();
            }
        }
    });
}
</script>
@endpush

@endsection
