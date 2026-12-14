@extends('layouts.master')

@section('main_content')
    <div class="container-fluid">
        <div class="page-title">
            <div class="row">
                <div class="col-6">
                    <h3>Activities & Audit Trail</h3>
                </div>
                <div class="col-6">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}"><i data-feather="home"></i></a>
                        </li>
                        <li class="breadcrumb-item active">Activities</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <div class="container-fluid">
        <!-- Statistics Cards -->
        <div class="row mb-3">
            <div class="col-xl-3 col-md-6">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted">Total Activities</h6>
                                <h3 class="mb-0" id="stat-total">-</h3>
                            </div>
                            <div class="icon-box bg-primary">
                                <i class="fa fa-list fa-2x text-white"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted">Active Users</h6>
                                <h3 class="mb-0" id="stat-users">-</h3>
                            </div>
                            <div class="icon-box bg-success">
                                <i class="fa fa-users fa-2x text-white"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted">Today's Actions</h6>
                                <h3 class="mb-0" id="stat-today">-</h3>
                            </div>
                            <div class="icon-box bg-info">
                                <i class="fa fa-clock fa-2x text-white"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted">This Week</h6>
                                <h3 class="mb-0" id="stat-week">-</h3>
                            </div>
                            <div class="icon-box bg-warning">
                                <i class="fa fa-calendar fa-2x text-white"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-sm-12">
                <div class="card">
                    <div class="card-header pb-0">
                        <h5>Activity Log & Audit Trail</h5>
                        <p class="text-muted">Complete tracking of all user actions, changes, and system events</p>
                    </div>
                    <div class="card-body">
                        <!-- Filters -->
                        <div class="row mb-3">
                            <div class="col-md-2">
                                <select class="form-select form-select-sm" id="filter-user">
                                    <option value="">All Users</option>
                                    @foreach($users as $user)
                                        <option value="{{ $user->id }}">{{ $user->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2">
                                <select class="form-select form-select-sm" id="filter-action">
                                    <option value="">All Actions</option>
                                    <option value="created">Created</option>
                                    <option value="updated">Updated</option>
                                    <option value="deleted">Deleted</option>
                                    <option value="login">Login</option>
                                    <option value="logout">Logout</option>
                                    <option value="assigned">Assigned</option>
                                    <option value="status_changed">Status Changed</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <select class="form-select form-select-sm" id="filter-model">
                                    <option value="">All Types</option>
                                    <option value="Lead">Leads</option>
                                    <option value="User">Users</option>
                                    <option value="Campaign">Campaigns</option>
                                    <option value="FollowUp">Follow-Ups</option>
                                    <option value="Conversion">Conversions</option>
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
                            <div class="col-md-2">
                                <button class="btn btn-sm btn-secondary w-100" id="reset-filters">
                                    <i class="fa fa-refresh"></i> Reset
                                </button>
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-10">
                                <input type="text" class="form-control form-control-sm" id="filter-search"
                                    placeholder="Search activities...">
                            </div>
                            <div class="col-md-2">
                                <button class="btn btn-sm btn-success w-100" onclick="exportActivities()">
                                    <i class="fa fa-download"></i> Export
                                </button>
                            </div>
                        </div>

                        <!-- Activities Table -->
                        <div class="table-responsive">
                            <table class="table table-hover table-sm" id="activities-table">
                                <thead>
                                    <tr>
                                        <th width="5%">S.No.</th>
                                        <th width="10%">User</th>
                                        <th width="10%">Action</th>
                                        <th width="10%">Type</th>
                                        <th width="35%">Description</th>
                                        <th width="10%">IP Address</th>
                                        <th width="15%">Time</th>
                                        <th width="5%">Details</th>
                                    </tr>
                                </thead>
                                <tbody id="activities-tbody">
                                    <tr>
                                        <td colspan="8" class="text-center py-4">
                                            <span class="spinner-border"></span> Loading activities...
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

    <!-- Activity Details Modal -->
    <div class="modal fade" id="activityModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Activity Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="activity-details">
                    <div class="text-center py-4">
                        <span class="spinner-border"></span> Loading...
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            let currentPage = 1;

            $(document).ready(function () {
                loadActivities();
                loadStats();

                $('#filter-user, #filter-action, #filter-model, #filter-date-from, #filter-date-to').on('change', function () {
                    currentPage = 1;
                    loadActivities();
                });

                $('#filter-search').on('keyup', debounce(function () {
                    currentPage = 1;
                    loadActivities();
                }, 500));

                $('#reset-filters').on('click', function () {
                    $('#filter-user, #filter-action, #filter-model, #filter-date-from, #filter-date-to, #filter-search').val('');
                    currentPage = 1;
                    loadActivities();
                    loadStats();
                });
            });

            function loadActivities() {
                $.ajax({
                    url: '{{ route("admin.activities.index") }}',
                    method: 'GET',
                    data: {
                        user_id: $('#filter-user').val(),
                        action: $('#filter-action').val(),
                        model_type: $('#filter-model').val(),
                        date_from: $('#filter-date-from').val(),
                        date_to: $('#filter-date-to').val(),
                        search: $('#filter-search').val(),
                        page: currentPage
                    },
                    success: function (response) {
                        if (response.success) {
                            renderTable(response.data, response.pagination);
                            renderPagination(response.pagination);
                        }
                    },
                    error: function () {
                        $('#activities-tbody').html('<tr><td colspan="8" class="text-center py-4 text-danger">Error loading activities</td></tr>');
                    }
                });
            }

            function loadStats() {
                $.ajax({
                    url: '{{ route("admin.activities.stats") }}',
                    method: 'GET',
                    data: {
                        date_from: $('#filter-date-from').val() || null,
                        date_to: $('#filter-date-to').val() || null
                    },
                    success: function (response) {
                        if (response.success) {
                            $('#stat-total').text(response.data.total_activities);
                            $('#stat-users').text(response.data.unique_users);
                            // You can add more stat calculations here
                        }
                    }
                });
            }

            function renderTable(activities, pagination) {
                let html = '';
                if (activities.length === 0) {
                    html = '<tr><td colspan="8" class="text-center py-4">No activities found</td></tr>';
                } else {
                    activities.forEach(function (activity, index) {
                        const actionBadge = getActionBadge(activity.action);
                        const serialNumber = (pagination.current_page - 1) * pagination.per_page + index + 1;

                        html += `<tr>
                            <td>${serialNumber}</td>
                            <td><small>${activity.user}</small></td>
                            <td><span class="badge ${actionBadge}">${activity.action.toUpperCase()}</span></td>
                            <td><small>${activity.model_type}</small></td>
                            <td><small>${activity.description || 'N/A'}</small></td>
                            <td><small>${activity.ip_address || 'N/A'}</small></td>
                            <td><small>${activity.time_ago}</small></td>
                            <td>
                                <button class="tc-action btn btn-sm btn-info" onclick="viewDetails(${activity.id})" title="View Details" aria-label="View Details" data-action="view"><i class="fa-solid fa-eye" aria-hidden="true"></i></button>
                            </td>
                        </tr>`;
                    });
                }
                $('#activities-tbody').html(html);
            }

            function getActionBadge(action) {
                const badges = {
                    'created': 'badge-success',
                    'updated': 'badge-warning',
                    'deleted': 'badge-danger',
                    'login': 'badge-info',
                    'logout': 'badge-secondary',
                    'assigned': 'badge-primary',
                    'status_changed': 'badge-warning'
                };
                return badges[action] || 'badge-secondary';
            }

            function renderPagination(pagination) {
                $('#pagination-info').html(`Showing page ${pagination.current_page} of ${pagination.last_page} (${pagination.total} total)`);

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
                loadActivities();
            }

            function viewDetails(id) {
                $('#activityModal').modal('show');
                $('#activity-details').html('<div class="text-center py-4"><span class="spinner-border"></span> Loading...</div>');

                $.ajax({
                    url: `/admin/activities/${id}`,
                    method: 'GET',
                    success: function (response) {
                        if (response.success) {
                            const activity = response.data;
                            let html = `
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <strong>User:</strong> ${activity.user}
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <strong>Action:</strong> <span class="badge ${getActionBadge(activity.action)}">${activity.action.toUpperCase()}</span>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <strong>Model Type:</strong> ${activity.model_type}
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <strong>Model ID:</strong> ${activity.model_id || 'N/A'}
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <strong>IP Address:</strong> ${activity.ip_address || 'N/A'}
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <strong>Time:</strong> ${activity.created_at}
                                    </div>
                                    <div class="col-12 mb-3">
                                        <strong>Description:</strong><br>
                                        ${activity.description || 'No description'}
                                    </div>
                                    <div class="col-12 mb-3">
                                        <strong>User Agent:</strong><br>
                                        <small>${activity.user_agent || 'N/A'}</small>
                                    </div>
                                </div>
                            `;

                            if (activity.changes) {
                                html += `
                                    <hr>
                                    <h6>Changes Made:</h6>
                                    <div class="table-responsive">
                                        <table class="table table-sm table-bordered">
                                            <thead>
                                                <tr>
                                                    <th>Field</th>
                                                    <th>Old Value</th>
                                                    <th>New Value</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                `;

                                for (const [field, values] of Object.entries(activity.changes)) {
                                    html += `
                                        <tr>
                                            <td><strong>${field}</strong></td>
                                            <td>${values.old || '<em>empty</em>'}</td>
                                            <td>${values.new || '<em>empty</em>'}</td>
                                        </tr>
                                    `;
                                }

                                html += `
                                            </tbody>
                                        </table>
                                    </div>
                                `;
                            }

                            $('#activity-details').html(html);
                        }
                    },
                    error: function () {
                        $('#activity-details').html('<div class="alert alert-danger">Error loading activity details</div>');
                    }
                });
            }

            function exportActivities() {
                const params = new URLSearchParams({
                    user_id: $('#filter-user').val() || '',
                    action: $('#filter-action').val() || '',
                    model_type: $('#filter-model').val() || '',
                    date_from: $('#filter-date-from').val() || '',
                    date_to: $('#filter-date-to').val() || '',
                    search: $('#filter-search').val() || ''
                });

                alert('Export functionality will be implemented soon.\nFilters: ' + params.toString());
            }

            function debounce(func, wait) {
                let timeout;
                return function executedFunction(...args) {
                    const later = () => {
                        clearTimeout(timeout);
                        func(...args);
                    };
                    clearTimeout(timeout);
                    timeout = setTimeout(later, wait);
                };
            }
        </script>

        <style>
            .icon-box {
                width: 60px;
                height: 60px;
                display: flex;
                align-items: center;
                justify-content: center;
                border-radius: 10px;
            }
        </style>
    @endpush
@endsection