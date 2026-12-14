@extends('layouts.master')

@section('main_content')
    <div class="container-fluid">
        <div class="page-title">
            <div class="row">
                <div class="col-6">
                    <h3>Campaign ROI Analysis</h3>
                </div>
                <div class="col-6">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}"><i data-feather="home"></i></a></li>
                        <li class="breadcrumb-item">Reports</li>
                        <li class="breadcrumb-item active">Campaign ROI</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <div class="container-fluid">

        {{-- Summary Cards --}}
        <div class="row mb-4" id="summary-cards" style="display:none !important;">
            <div class="col-xl-2 col-sm-6 col-12">
                <div class="card o-hidden widget-cards" style="background:linear-gradient(135deg,#667eea,#764ba2);">
                    <div class="card-body p-3">
                        <div class="media static-top-widget row">
                            <div class="align-self-center text-center col-4">
                                <i class="fa fa-bullhorn fa-2x text-white"></i>
                            </div>
                            <div class="media-body col-8">
                                <span class="m-0 text-white-50" style="font-size:11px;">Campaigns</span>
                                <h4 class="mb-0 text-white font-weight-bold" id="sum-campaigns">0</h4>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-2 col-sm-6 col-12">
                <div class="card o-hidden widget-cards" style="background:linear-gradient(135deg,#11998e,#38ef7d);">
                    <div class="card-body p-3">
                        <div class="media static-top-widget row">
                            <div class="align-self-center text-center col-4">
                                <i class="fa fa-users fa-2x text-white"></i>
                            </div>
                            <div class="media-body col-8">
                                <span class="m-0 text-white-50" style="font-size:11px;">Total Leads</span>
                                <h4 class="mb-0 text-white font-weight-bold" id="sum-leads">0</h4>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6 col-12">
                <div class="card o-hidden widget-cards" style="background:linear-gradient(135deg,#f7971e,#ffd200);">
                    <div class="card-body p-3">
                        <div class="media static-top-widget row">
                            <div class="align-self-center text-center col-4">
                                <i class="fa fa-inr fa-2x text-white"></i>
                            </div>
                            <div class="media-body col-8">
                                <span class="m-0 text-white-50" style="font-size:11px;">Total Budget</span>
                                <h4 class="mb-0 text-white font-weight-bold" id="sum-budget">₹0</h4>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-2 col-sm-6 col-12">
                <div class="card o-hidden widget-cards" style="background:linear-gradient(135deg,#43cea2,#185a9d);">
                    <div class="card-body p-3">
                        <div class="media static-top-widget row">
                            <div class="align-self-center text-center col-4">
                                <i class="fa fa-check-circle fa-2x text-white"></i>
                            </div>
                            <div class="media-body col-8">
                                <span class="m-0 text-white-50" style="font-size:11px;">Conversions</span>
                                <h4 class="mb-0 text-white font-weight-bold" id="sum-conversions">0</h4>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6 col-12">
                <div class="card o-hidden widget-cards" style="background:linear-gradient(135deg,#fc4438,#fc9834);">
                    <div class="card-body p-3">
                        <div class="media static-top-widget row">
                            <div class="align-self-center text-center col-4">
                                <i class="fa fa-percent fa-2x text-white"></i>
                            </div>
                            <div class="media-body col-8">
                                <span class="m-0 text-white-50" style="font-size:11px;">Avg Conv. Rate</span>
                                <h4 class="mb-0 text-white font-weight-bold" id="sum-conv-rate">0%</h4>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Main Report Card --}}
        <div class="card">
            <div class="card-header pb-0">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div>
                        <h5 class="mb-1">Campaign Return on Investment Analysis</h5>
                        <small class="text-muted">Filter by date range, campaign name or campaign ID to analyse performance</small>
                    </div>
                    <div class="d-flex gap-2">
                        <button class="btn btn-success btn-sm" onclick="exportReport('excel')">
                            <i class="fa fa-file-excel-o"></i> Excel
                        </button>
                        <button class="btn btn-danger btn-sm" onclick="exportReport('pdf')">
                            <i class="fa fa-file-pdf-o"></i> PDF
                        </button>
                    </div>
                </div>
            </div>

            <div class="card-body">
                {{-- Filter Row --}}
                <div class="row g-2 mb-4">
                    <div class="col-12 col-md-6 col-lg-3">
                        <label class="form-label small fw-semibold mb-1"><i class="fa fa-calendar me-1 text-primary"></i>From Date</label>
                        <input type="date" class="form-control" id="date-from" value="{{ now()->subDays(30)->format('Y-m-d') }}">
                    </div>
                    <div class="col-12 col-md-6 col-lg-3">
                        <label class="form-label small fw-semibold mb-1"><i class="fa fa-calendar-check-o me-1 text-primary"></i>To Date</label>
                        <input type="date" class="form-control" id="date-to" value="{{ now()->format('Y-m-d') }}">
                    </div>
                    <div class="col-12 col-md-6 col-lg-3">
                        <label class="form-label small fw-semibold mb-1"><i class="fa fa-bullhorn me-1 text-primary"></i>Campaign</label>
                        <select class="form-control select2-campaign" id="campaign-id-filter" style="width:100%;">
                            <option value="">— All Campaigns —</option>
                            @foreach($campaigns as $c)
                                <option value="{{ $c->id }}">{{ $c->name }}{{ $c->campaign_id ? ' ('.$c->campaign_id.')' : '' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-md-6 col-lg-3">
                        <label class="form-label small fw-semibold mb-1"><i class="fa fa-search me-1 text-primary"></i>Search by Name / Campaign ID</label>
                        <div class="input-group">
                            <input type="text" class="form-control" id="campaign-search" placeholder="Search campaign...">
                            <button class="btn btn-primary" onclick="loadReport()">
                                <i class="fa fa-search"></i> Generate
                            </button>
                        </div>
                    </div>
                </div>

                {{-- Table --}}
                <div class="table-responsive">
                    <table class="table table-hover table-bordered align-middle" id="roi-table">
                        <thead class="table-light">
                            <tr>
                                <th style="min-width:140px;">Campaign</th>
                                <th style="min-width:110px;">Campaign ID</th>
                                <th>Platform</th>
                                <th>Duration</th>
                                <th>Budget</th>
                                <th>Leads</th>
                                <th>Conversions</th>
                                <th>Conv. Rate</th>
                                <th>Cost / Lead</th>
                                <th>ROI</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody id="report-tbody">
                            <tr>
                                <td colspan="11" class="text-center py-5">
                                    <span class="spinner-border text-primary" role="status"></span>
                                    <p class="mt-2 text-muted">Loading campaigns...</p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                {{-- Results count --}}
                <div class="d-flex justify-content-end mt-2">
                    <small class="text-muted" id="result-count"></small>
                </div>
            </div>
        </div>
    </div>

    @push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/vendors/select2.css') }}">
    <style>
        .roi-badge {
            font-size: 13px;
            padding: 5px 10px;
            border-radius: 6px;
            font-weight: 600;
        }
        .platform-badge {
            font-size: 11px;
            padding: 3px 8px;
            border-radius: 4px;
            text-transform: uppercase;
            font-weight: 700;
            letter-spacing: 0.5px;
        }
        .platform-facebook  { background: #1877f2; color:#fff; }
        .platform-instagram { background: linear-gradient(45deg,#f09433,#e6683c,#dc2743,#cc2366,#bc1888); color:#fff; }
        .platform-google    { background: #4285f4; color:#fff; }
        .platform-whatsapp  { background: #25d366; color:#fff; }
        .platform-other, .platform-manual, .platform-landing_page, .platform-na, .platform-website, .platform-referral {
            background: #6c757d; color:#fff;
        }
        .progress-sm { height: 6px; border-radius: 3px; }
        #roi-table th { font-size: 12px; text-transform: uppercase; letter-spacing: 0.4px; }
        .widget-cards .media { align-items: center; }
    </style>
    @endpush

    @push('scripts')
    <script src="{{ asset('assets/js/select2/select2.full.min.js') }}"></script>
    <script>
        $(document).ready(function () {

            // Initialise Select2 for the campaign dropdown
            $('.select2-campaign').select2({
                placeholder: '— All Campaigns —',
                allowClear: true,
                width: '100%',
            });

            loadReport();

            // Also trigger on dropdown change for convenience
            $('#campaign-id-filter').on('change', function() {
                // Clear the text search when using dropdown
                if ($(this).val()) $('#campaign-search').val('');
                loadReport();
            });

            // Debounce text search
            let debounce;
            $('#campaign-search').on('keyup', function() {
                if ($(this).val()) $('#campaign-id-filter').val('');
                clearTimeout(debounce);
                debounce = setTimeout(loadReport, 600);
            });

            // Trigger on date change
            $('#date-from, #date-to').on('change', loadReport);
        });

        function loadReport() {
            $('#report-tbody').html('<tr><td colspan="11" class="text-center py-5"><span class="spinner-border spinner-border-sm text-primary" role="status"></span> Loading...</td></tr>');
            $('#result-count').text('');
            $('#summary-cards').hide();

            $.ajax({
                url: '{{ route("admin.reports.campaign-roi") }}',
                data: {
                    date_from:       $('#date-from').val(),
                    date_to:         $('#date-to').val(),
                    campaign_id:     $('#campaign-id-filter').val(),
                    campaign_search: $('#campaign-search').val(),
                },
                success: function (r) {
                    if (!r.success) return;

                    // Update summary cards
                    if (r.totals) {
                        $('#sum-campaigns').text(r.totals.total_campaigns);
                        $('#sum-leads').text(r.totals.total_leads);
                        $('#sum-budget').text('₹' + r.totals.total_budget);
                        $('#sum-conversions').text(r.totals.total_conversions);
                        $('#sum-conv-rate').text(r.totals.avg_conversion_rate + '%');
                        $('#summary-cards').show();
                    }

                    if (!r.data || r.data.length === 0) {
                        $('#report-tbody').html('<tr><td colspan="11" class="text-center py-5 text-muted"><i class="fa fa-inbox fa-2x d-block mb-2"></i>No campaigns found for the selected filters.</td></tr>');
                        return;
                    }

                    let html = '';
                    r.data.forEach(function (c) {
                        const roiClass   = c.roi >= 100 ? 'success' : c.roi >= 0 ? 'warning' : 'danger';
                        const roiBg      = c.roi >= 100 ? '#d4edda' : c.roi >= 0 ? '#fff3cd' : '#f8d7da';
                        const roiColor   = c.roi >= 100 ? '#155724' : c.roi >= 0 ? '#856404' : '#721c24';
                        const statusBadge = c.status === 'active'
                            ? '<span class="badge badge-light-success">Active</span>'
                            : '<span class="badge badge-light-secondary">' + (c.status ?? 'Inactive').charAt(0).toUpperCase() + (c.status ?? 'Inactive').slice(1) + '</span>';
                        const platform   = (c.platform || 'na').toLowerCase().replace(/\s+/g,'_');
                        const convBar    = c.conversion_rate > 0
                            ? `<div class="progress progress-sm mt-1"><div class="progress-bar bg-success" style="width:${Math.min(c.conversion_rate,100)}%"></div></div>`
                            : '';

                        html += `<tr>
                            <td>
                                <strong>${c.campaign}</strong>
                            </td>
                            <td>
                                <code class="text-muted" style="font-size:12px;">${c.campaign_id}</code>
                            </td>
                            <td>
                                <span class="platform-badge platform-${platform}">${c.platform}</span>
                            </td>
                            <td style="font-size:12px; white-space:nowrap;">
                                <i class="fa fa-calendar-o text-muted me-1"></i>${c.start_date}<br>
                                <i class="fa fa-arrow-right text-muted me-1" style="font-size:10px;"></i>${c.end_date}
                            </td>
                            <td><strong>₹${c.budget}</strong></td>
                            <td><span class="badge badge-light-primary fs-6">${c.total_leads}</span></td>
                            <td><span class="badge badge-light-success fs-6">${c.conversions}</span></td>
                            <td>
                                <span class="fw-semibold">${c.conversion_rate}%</span>
                                ${convBar}
                            </td>
                            <td>₹${c.cost_per_lead}</td>
                            <td>
                                <span class="roi-badge" style="background:${roiBg}; color:${roiColor};">
                                    ${c.roi >= 0 ? '+' : ''}${c.roi}%
                                </span>
                            </td>
                            <td>${statusBadge}</td>
                        </tr>`;
                    });

                    $('#report-tbody').html(html);
                    $('#result-count').text('Showing ' + r.data.length + ' campaign(s)');
                },
                error: function() {
                    $('#report-tbody').html('<tr><td colspan="11" class="text-center py-4 text-danger"><i class="fa fa-exclamation-triangle me-1"></i>Failed to load report. Please try again.</td></tr>');
                }
            });
        }

        function exportReport(format) {
            const url    = format === 'excel' ? '{{ route("admin.reports.export.excel") }}' : '{{ route("admin.reports.export.pdf") }}';
            const params = new URLSearchParams({
                type:            'campaign-roi',
                date_from:       $('#date-from').val(),
                date_to:         $('#date-to').val(),
                campaign_id:     $('#campaign-id-filter').val(),
                campaign_search: $('#campaign-search').val(),
            });
            window.location.href = `${url}?${params.toString()}`;
        }
    </script>
    @endpush
@endsection