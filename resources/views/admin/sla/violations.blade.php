@extends('layouts.master')

@section('main_content')
    <div class="container-fluid">
        <div class="page-title">
            <div class="row">
                <div class="col-6">
                    <h3>SLA Violations</h3>
                </div>
                <div class="col-6">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}"><i data-feather="home"></i></a>
                        </li>
                        <li class="breadcrumb-item">SLA</li>
                        <li class="breadcrumb-item active">Violations</li>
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
                            <h5>SLA Violations Report</h5>
                            <button class="btn btn-success btn-sm" onclick="exportReport()">
                                <i class="fa fa-download"></i> Export Report
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <!-- Filters -->
                        <div class="row mb-3">
                            <div class="col-md-2">
                                <select class="form-select form-select-sm" id="filter-status">
                                    <option value="">All Status</option>
                                    <option value="open">Open</option>
                                    <option value="escalated">Escalated</option>
                                    <option value="resolved">Resolved</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <select class="form-select form-select-sm" id="filter-type">
                                    <option value="">All Types</option>
                                    <option value="first_contact">First Contact</option>
                                    <option value="follow_up">Follow-Up</option>
                                    <option value="escalation">Escalation</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <select class="form-select form-select-sm" id="filter-campaign">
                                    <option value="">All Campaigns</option>
                                    @foreach($campaigns as $campaign)
                                        <option value="{{ $campaign->id }}">{{ $campaign->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2">
                                <input type="date" class="form-control form-control-sm" id="filter-date-from"
                                    placeholder="From Date">
                            </div>
                            <div class="col-md-2">
                                <input type="date" class="form-control form-control-sm" id="filter-date-to"
                                    placeholder="To Date">
                            </div>
                            <div class="col-md-1">
                                <button class="btn btn-sm btn-secondary" id="reset-filters">
                                    <i class="fa fa-refresh"></i>
                                </button>
                            </div>
                        </div>

                        <!-- Violations Table -->
                        <div class="table-responsive">
                            <table class="table table-hover" id="violations-table">
                                <thead>
                                    <tr>
                                        <th>S.No.</th>
                                        <th>Lead</th>
                                        <th>Type</th>
                                        <th>Delay</th>
                                        <th>Assigned User</th>
                                        <th>Escalated To</th>
                                        <th>Status</th>
                                        <th>Created</th>
                                        <th>Resolved</th>
                                    </tr>
                                </thead>
                                <tbody id="violations-tbody">
                                    <tr>
                                        <td colspan="9" class="text-center py-4">
                                            <span class="spinner-border"></span> Loading...
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <!-- Pagination -->
                        <div class="d-flex justify-content-between align-items-center mt-3">
                            <div id="pagination-info"></div>
                            <nav>
                                <ul class="pagination pagination-sm" id="pagination-links"></ul>
                            </nav>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            let currentPage = 1;

            $(document).ready(function () {
                loadViolations();

                $('#filter-status, #filter-type, #filter-campaign, #filter-date-from, #filter-date-to').on('change', function () {
                    currentPage = 1;
                    loadViolations();
                });

                $('#reset-filters').on('click', function () {
                    $('#filter-status, #filter-type, #filter-campaign, #filter-date-from, #filter-date-to').val('');
                    currentPage = 1;
                    loadViolations();
                });
            });

            function loadViolations() {
                $.ajax({
                    url: '{{ route("admin.sla.violations") }}',
                    method: 'GET',
                    data: {
                        status: $('#filter-status').val(),
                        violation_type: $('#filter-type').val(),
                        campaign_id: $('#filter-campaign').val(),
                        date_from: $('#filter-date-from').val(),
                        date_to: $('#filter-date-to').val(),
                        page: currentPage
                    },
                    success: function (response) {
                        if (response.success) {
                            renderTable(response.data, response.pagination);
                            renderPagination(response.pagination);
                        }
                    },
                    error: function () {
                        alert('Error loading violations');
                    }
                });
            }

            function renderTable(violations, pagination) {
                let html = '';
                if (violations.length === 0) {
                    html = '<tr><td colspan="9" class="text-center py-4">No violations found</td></tr>';
                } else {
                    violations.forEach(function (v, index) {
                        const serialNumber = (pagination.current_page - 1) * pagination.per_page + index + 1;
                        const statusBadge = v.status === 'open' ? 'badge-warning' :
                            v.status === 'escalated' ? 'badge-danger' : 'badge-success';

                        html += `<tr>
                            <td>${serialNumber}</td>
                            <td>
                                <a href="/admin/leads/${v.lead_id}">${v.lead_name}</a><br>
                                <small class="text-muted">${v.lead_phone}</small>
                            </td>
                            <td><span class="badge badge-info">${v.violation_type}</span></td>
                            <td><span class="badge badge-danger">${v.delay_text}</span></td>
                            <td>${v.assigned_user}</td>
                            <td>${v.escalated_to || '-'}</td>
                            <td><span class="badge ${statusBadge}">${v.status.toUpperCase()}</span></td>
                            <td><small>${v.created_at}</small></td>
                            <td><small>${v.resolved_at || '-'}</small></td>
                        </tr>`;
                    });
                }
                $('#violations-tbody').html(html);
            }

            function renderPagination(pagination) {
                $('#pagination-info').html(`Showing ${pagination.current_page} of ${pagination.last_page} pages (${pagination.total} total)`);

                let html = '';
                if (pagination.current_page > 1) {
                    html += `<li class="page-item"><a class="page-link" href="#" onclick="changePage(${pagination.current_page - 1}); return false;">Previous</a></li>`;
                }

                for (let i = 1; i <= pagination.last_page; i++) {
                    if (i === pagination.current_page) {
                        html += `<li class="page-item active"><span class="page-link">${i}</span></li>`;
                    } else if (i === 1 || i === pagination.last_page || (i >= pagination.current_page - 2 && i <= pagination.current_page + 2)) {
                        html += `<li class="page-item"><a class="page-link" href="#" onclick="changePage(${i}); return false;">${i}</a></li>`;
                    }
                }

                if (pagination.current_page < pagination.last_page) {
                    html += `<li class="page-item"><a class="page-link" href="#" onclick="changePage(${pagination.current_page + 1}); return false;">Next</a></li>`;
                }

                $('#pagination-links').html(html);
            }

            function changePage(page) {
                currentPage = page;
                loadViolations();
            }

            function exportReport() {
                const params = new URLSearchParams({
                    date_from: $('#filter-date-from').val() || '',
                    date_to: $('#filter-date-to').val() || ''
                });

                window.location.href = '{{ route("admin.sla.export") }}?' + params.toString();
            }
        </script>
    @endpush
@endsection