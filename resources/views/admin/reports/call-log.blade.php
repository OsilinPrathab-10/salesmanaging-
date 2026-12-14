@extends('layouts.master')

@section('main_content')
    <div class="container-fluid">
        <div class="page-title">
            <div class="row">
                <div class="col-6">
                    <h3>User-wise Call Log Report</h3>
                </div>
                <div class="col-6">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}"><i data-feather="home"></i></a></li>
                        <li class="breadcrumb-item">Reports</li>
                        <li class="breadcrumb-item active">Call Log Report</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <style>
        /* Fix Select2 alignment with Cuba theme form-control */
        .select2-container--default .select2-selection--single {
            height: 38px !important;
            border: 1px solid #ced4da !important;
            border-radius: 0.25rem !important;
            padding-top: 2px !important;
        }
        .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 32px !important;
            padding-left: 15px !important;
            color: #495057 !important;
        }
        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 34px !important;
        }
        .select2-container {
            width: 100% !important;
            display: block;
        }
        /* Slightly adjust from/to date and apply button to match Select2 alignment */
        #custom-from, #custom-to, #apply-btn-wrap .btn {
            position: relative;
            top: 2px;
        }
    </style>

    <div class="container-fluid">

        {{-- Summary Cards --}}
        <div class="row" id="summary-cards">
            <div class="col-xl-3 col-sm-6">
                <div class="card o-hidden">
                    <div class="card-body bg-primary b-r-4">
                        <div class="media static-top-widget">
                            <div class="align-self-center text-center"><i data-feather="phone-call"></i></div>
                            <div class="media-body">
                                <span class="m-0">Total Calls</span>
                                <h4 class="mb-0 counter" id="total-calls-count">0</h4>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6">
                <div class="card o-hidden">
                    <div class="card-body bg-success b-r-4">
                        <div class="media static-top-widget">
                            <div class="align-self-center text-center"><i data-feather="phone-outgoing"></i></div>
                            <div class="media-body">
                                <span class="m-0">Outgoing</span>
                                <h4 class="mb-0 counter" id="total-outgoing-count">0</h4>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6">
                <div class="card o-hidden">
                    <div class="card-body bg-warning b-r-4">
                        <div class="media static-top-widget">
                            <div class="align-self-center text-center"><i data-feather="phone-incoming"></i></div>
                            <div class="media-body">
                                <span class="m-0">Incoming</span>
                                <h4 class="mb-0 counter" id="total-incoming-count">0</h4>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-2 col-sm-6">
                <div class="card o-hidden">
                    <div class="card-body bg-danger b-r-4">
                        <div class="media static-top-widget">
                            <div class="align-self-center text-center"><i data-feather="phone-missed"></i></div>
                            <div class="media-body">
                                <span class="m-0">Failed</span>
                                <h4 class="mb-0 counter" id="total-failed-count">0</h4>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-2 col-sm-6">
                <div class="card o-hidden">
                    <div class="card-body bg-secondary b-r-4">
                        <div class="media static-top-widget">
                            <div class="align-self-center text-center"><i data-feather="phone-off"></i></div>
                            <div class="media-body">
                                <span class="m-0">Missed</span>
                                <h4 class="mb-0 counter" id="total-missed-count">0</h4>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Filters + Table --}}
        <div class="row">
            <div class="col-sm-12">
                <div class="card">
                    <div class="card-header pb-0">
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <h5 class="mb-0">Call Activity by User</h5>
                            <button class="btn btn-success btn-sm" onclick="exportCSV()">
                                <i class="fa fa-file-excel"></i> Export CSV
                            </button>
                        </div>
                    </div>
                    <div class="card-body">

                        {{-- Filter Row --}}
                        <div class="row mb-3 align-items-end">
                            <div class="col-md-3">
                                <label class="form-label">Quick Filter</label>
                                <select class="form-control select2" id="filter-preset">
                                    <option value="today">Today</option>
                                    <option value="yesterday">Yesterday</option>
                                    <option value="this_week">This Week</option>
                                    <option value="last_week">Last Week</option>
                                    <option value="custom">Custom Range</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Filter by User</label>
                                <select class="form-control select2" id="filter-user">
                                    <option value="">All Users (Search...)</option>
                                    @foreach($users as $user)
                                        <option value="{{ $user->id }}">{{ $user->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2" id="custom-from-wrap" style="display:none;">
                                <label class="form-label">From</label>
                                <input type="date" class="form-control" id="custom-from" value="{{ now()->subDays(7)->format('Y-m-d') }}">
                            </div>
                            <div class="col-md-2" id="custom-to-wrap" style="display:none;">
                                <label class="form-label">To</label>
                                <input type="date" class="form-control" id="custom-to" value="{{ now()->format('Y-m-d') }}">
                            </div>
                            <div class="col-md-2" id="apply-btn-wrap">
                                <label class="form-label">&nbsp;</label>
                                <button class="btn btn-primary btn-block w-100" onclick="loadReport()">
                                    <i class="fa fa-search"></i> Apply
                                </button>
                            </div>
                        </div>

                        {{-- Period tag --}}
                        <p class="text-muted mb-2" id="period-label"></p>

                        {{-- Table --}}
                        <div class="table-responsive">
                            <table class="table table-hover table-bordered" id="call-log-table">
                                <thead class="table-dark">
                                    <tr>
                                        <th>#</th>
                                        <th>User</th>
                                        <th>Role</th>
                                        <th class="text-center">Total Calls</th>
                                        <th class="text-center text-success">Outgoing</th>
                                        <th class="text-center text-warning">Incoming</th>
                                        <th class="text-center text-info">Answered</th>
                                        <th class="text-center text-danger">Failed</th>
                                        <th class="text-center text-secondary">Missed</th>
                                        <th class="text-center">Total Duration</th>
                                    </tr>
                                </thead>
                                <tbody id="report-tbody">
                                    <tr>
                                        <td colspan="10" class="text-center py-4">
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
    </div>

    @push('scripts')
    <script>
        $(document).ready(function () {
            $('#filter-preset').select2({
                placeholder: "Select Range...",
                width: '100%'
            });

            $('#filter-user').select2({
                placeholder: "Search User...",
                allowClear: true,
                width: '100%'
            });

            loadReport();

            $('#filter-preset').on('change', function () {
                if ($(this).val() === 'custom') {
                    $('#custom-from-wrap, #custom-to-wrap').show();
                } else {
                    $('#custom-from-wrap, #custom-to-wrap').hide();
                }
            });
        });

        function loadReport() {
            const filter  = $('#filter-preset').val();
            const userId  = $('#filter-user').val();
            const params  = { filter, user_id: userId };

            if (filter === 'custom') {
                params.date_from = $('#custom-from').val();
                params.date_to   = $('#custom-to').val();
            }

            $('#report-tbody').html('<tr><td colspan="10" class="text-center py-4"><span class="spinner-border spinner-border-sm"></span> Loading...</td></tr>');

            $.ajax({
                url: '{{ route("admin.reports.call-log") }}',
                method: 'GET',
                data: params,
                success: function (res) {
                    if (res.success) {
                        renderTable(res.data);
                        updateSummaryCards(res.data);
                        $('#period-label').text('Showing data from ' + res.period.from + ' to ' + res.period.to);
                    }
                },
                error: function () {
                    $('#report-tbody').html('<tr><td colspan="10" class="text-center text-danger">Error loading report. Please try again.</td></tr>');
                }
            });
        }

        function renderTable(data) {
            if (!data || data.length === 0) {
                $('#report-tbody').html('<tr><td colspan="10" class="text-center py-4">No call data found for this period.</td></tr>');
                return;
            }

            let html = '';
            data.forEach(function (row, i) {
                const rateClass = row.answer_rate >= 70 ? 'success' : row.answer_rate >= 40 ? 'warning' : 'danger';
                html += `
                    <tr>
                        <td>${i + 1}</td>
                        <td><strong>${row.user}</strong></td>
                        <td><span class="badge badge-secondary">${row.role}</span></td>
                        <td class="text-center"><strong>${row.total_calls}</strong></td>
                        <td class="text-center text-success">${row.outgoing}</td>
                        <td class="text-center text-warning">${row.incoming}</td>
                        <td class="text-center text-info">${row.answered}</td>
                        <td class="text-center text-danger">${row.failed}</td>
                        <td class="text-center text-secondary">${row.missed}</td>
                        <td class="text-center"><span class="badge badge-primary">${row.total_duration}</span></td>
                    </tr>`;
            });
            $('#report-tbody').html(html);
        }

        function updateSummaryCards(data) {
            const totalCalls    = data.reduce((s, r) => s + r.total_calls, 0);
            const totalOutgoing = data.reduce((s, r) => s + r.outgoing, 0);
            const totalIncoming = data.reduce((s, r) => s + r.incoming, 0);
            const totalFailed   = data.reduce((s, r) => s + r.failed, 0);
            const totalMissed   = data.reduce((s, r) => s + r.missed, 0);

            $('#total-calls-count').text(totalCalls);
            $('#total-outgoing-count').text(totalOutgoing);
            $('#total-incoming-count').text(totalIncoming);
            $('#total-failed-count').text(totalFailed);
            $('#total-missed-count').text(totalMissed);
        }

        function exportCSV() {
            const filter  = $('#filter-preset').val();
            const userId  = $('#filter-user').val();
            const params  = new URLSearchParams({
                type: 'call-log',
                filter: filter,
                user_id: userId
            });

            if (filter === 'custom') {
                params.append('date_from', $('#custom-from').val());
                params.append('date_to', $('#custom-to').val());
            }

            window.location.href = '{{ route("admin.reports.export.excel") }}?' + params.toString();
        }
    </script>
    @endpush
@endsection
