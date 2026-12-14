@extends('layouts.master')

@section('main_content')
    @push('styles')
        <link rel="stylesheet" type="text/css" href="{{ asset('assets/css/vendors/sweetalert2.css') }}">
    @endpush

    <div class="container-fluid">
        <div class="page-title">
            <div class="row">
                <div class="col-6">
                    <h3>Sales Targets</h3>
                </div>
                <div class="col-6">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}"><i data-feather="home"></i></a>
                        </li>
                        <li class="breadcrumb-item">Sales Team</li>
                        <li class="breadcrumb-item active">Targets</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <!-- Container-fluid starts-->
    <div class="container-fluid">
        <div class="row">
            <div class="col-sm-12">
                <div class="card">
                    <div class="card-header pb-0">
                        <div class="d-flex justify-content-between align-items-center">
                            <h5>Sales Targets</h5>
                            <button class="btn btn-primary btn-sm" id="create-target-btn">
                                <i class="fa fa-plus"></i> Add New Target
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <!-- Filters -->
                        <div class="row mb-3">
                            <div class="col-md-2">
                                <select class="form-select form-select-sm" id="filter-target-type">
                                    <option value="">All Types</option>
                                    <option value="team">Team</option>
                                    <option value="individual">Individual</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <select class="form-select form-select-sm" id="filter-period-type">
                                    <option value="">All Periods</option>
                                    <option value="monthly">Monthly</option>
                                    <option value="quarterly">Quarterly</option>
                                    <option value="yearly">Yearly</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <select class="form-select form-select-sm" id="filter-team">
                                    <option value="">All Teams</option>
                                    @foreach($teams as $team)
                                        <option value="{{ $team->id }}">{{ $team->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3">
                                <select class="form-select form-select-sm" id="filter-user">
                                    <option value="">All Users</option>
                                    @foreach($users as $user)
                                        <option value="{{ $user->id }}">{{ $user->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2">
                                <button class="btn btn-sm btn-secondary" id="reset-filters">
                                    <i class="fa fa-refresh"></i> Reset
                                </button>
                            </div>
                        </div>

                        <!-- Targets Table -->
                        <div class="table-responsive">
                            <table class="table table-hover" id="targets-table">
                                <thead>
                                    <tr>
                                        <th>S.No.</th>
                                        <th>Type</th>
                                        <th>Target Name</th>
                                        <th>Period</th>
                                        <th>Duration</th>
                                        <th>Leads</th>
                                        <th>Conversions</th>
                                        <th>Revenue</th>
                                        <th>Achievement</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="targets-tbody">
                                    <tr>
                                        <td colspan="11" class="text-center py-4">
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
    <!-- Container-fluid Ends-->

    <!-- Create/Edit Target Modal -->
    <div class="modal fade" id="targetModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="targetModalLabel">Create Target</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="target-form">
                    <div class="modal-body">
                        <input type="hidden" id="target-id">

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Target Type <span class="text-danger">*</span></label>
                                <select class="form-select" id="target-type" required>
                                    <option value="">Choose type...</option>
                                    <option value="team">Team Target</option>
                                    <option value="individual">Individual Target</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Period Type <span class="text-danger">*</span></label>
                                <select class="form-select" id="period-type" required>
                                    <option value="">Choose period...</option>
                                    <option value="monthly">Monthly</option>
                                    <option value="quarterly">Quarterly</option>
                                    <option value="yearly">Yearly</option>
                                </select>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3" id="team-select-wrapper" style="display: none;">
                                <label class="form-label">Team <span class="text-danger">*</span></label>
                                <select class="form-select" id="target-team-id">
                                    <option value="">Choose team...</option>
                                    @foreach($teams as $team)
                                        <option value="{{ $team->id }}">{{ $team->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6 mb-3" id="user-select-wrapper" style="display: none;">
                                <label class="form-label">User <span class="text-danger">*</span></label>
                                <select class="form-select" id="target-user-id">
                                    <option value="">Choose user...</option>
                                    @foreach($users as $user)
                                        <option value="{{ $user->id }}">{{ $user->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Start Date <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" id="start-date" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">End Date <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" id="end-date" required>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Target Leads <span class="text-danger">*</span></label>
                                <input type="number" class="form-control" id="target-leads" min="0" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Target Conversions <span class="text-danger">*</span></label>
                                <input type="number" class="form-control" id="target-conversions" min="0" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Target Revenue <span class="text-danger">*</span></label>
                                <input type="number" class="form-control" id="target-revenue" min="0" step="0.01" required>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Target</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- View Progress Modal -->
    <div class="modal fade" id="progressModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Target Progress</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="progress-modal-content">
                    <!-- Content will be loaded via AJAX -->
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
        <script src="{{ asset('assets/js/sweet-alert/sweetalert.min.js') }}"></script>
        <script>
            let currentPage = 1;
            let currentFilters = {};
            let targetModal, progressModal;

            $(document).ready(function () {
                targetModal = new bootstrap.Modal(document.getElementById('targetModal'));
                progressModal = new bootstrap.Modal(document.getElementById('progressModal'));

                loadTargets();

                // Filter changes
                $('#filter-target-type, #filter-period-type, #filter-team, #filter-user').on('change', function () {
                    currentPage = 1;
                    loadTargets();
                });

                // Reset filters
                $('#reset-filters').on('click', function () {
                    $('#filter-target-type, #filter-period-type, #filter-team, #filter-user').val('');
                    currentPage = 1;
                    loadTargets();
                });

                // Create target button
                $('#create-target-btn').on('click', function () {
                    openCreateTargetModal();
                });

                // Target type change
                $('#target-type').on('change', function () {
                    const type = $(this).val();
                    if (type === 'team') {
                        $('#team-select-wrapper').show();
                        $('#user-select-wrapper').hide();
                        $('#target-team-id').prop('required', true);
                        $('#target-user-id').prop('required', false);
                    } else if (type === 'individual') {
                        $('#team-select-wrapper').hide();
                        $('#user-select-wrapper').show();
                        $('#target-team-id').prop('required', false);
                        $('#target-user-id').prop('required', true);
                    } else {
                        $('#team-select-wrapper, #user-select-wrapper').hide();
                    }
                });

                // Submit target form
                $('#target-form').on('submit', function (e) {
                    e.preventDefault();
                    saveTarget();
                });
            });

            function loadTargets() {
                currentFilters = {
                    target_type: $('#filter-target-type').val(),
                    period_type: $('#filter-period-type').val(),
                    team_id: $('#filter-team').val(),
                    user_id: $('#filter-user').val(),
                    page: currentPage
                };

                $.ajax({
                    url: '{{ route("admin.targets.index") }}',
                    method: 'GET',
                    data: currentFilters,
                    success: function (response) {
                        if (response.success) {
                            renderTargetsTable(response.data, response.pagination);
                            renderPagination(response.pagination);
                        }
                    },
                    error: function () {
                        showToast('Error loading targets', 'error');
                    }
                });
            }

            function renderTargetsTable(targets, pagination) {
                let html = '';
                if (targets.length === 0) {
                    html = '<tr><td colspan="11" class="text-center py-4">No targets found</td></tr>';
                } else {
                    targets.forEach(function (target, index) {
                        const serialNumber = ((currentPage - 1) * pagination.per_page) + index + 1;
                        let achievementColor = target.overall_achievement >= 100 ? 'success' :
                            target.overall_achievement >= 75 ? 'info' :
                                target.overall_achievement >= 50 ? 'warning' : 'danger';

                        let typeColor = target.target_type === 'Team' ? 'primary' : 'info';
                        let statusBadge = target.is_active
                            ? '<span class="badge badge-success">Active</span>'
                            : target.is_achieved
                                ? '<span class="badge badge-primary">Achieved</span>'
                                : '<span class="badge badge-secondary">Completed</span>';

                        html += `<tr>
                                                            <td>${serialNumber}</td>
                                                            <td><span class="badge badge-${typeColor}">${target.target_type}</span></td>
                                                            <td><strong>${target.target_name || 'N/A'}</strong></td>
                                                            <td>${target.period_type}</td>
                                                            <td><small class="text-muted">${target.start_date} to ${target.end_date}</small></td>
                                                            <td>${target.achieved_leads}/${target.target_leads}</td>
                                                            <td>${target.achieved_conversions}/${target.target_conversions}</td>
                                                            <td>₹${target.achieved_revenue}/₹${target.target_revenue}</td>
                                                            <td>
                                                                <div class="progress" style="height: 12px; margin-bottom: 2px;">
                                                                    <div class="progress-bar bg-${achievementColor}" role="progressbar" 
                                                                         style="width: ${Math.min(target.overall_achievement, 100)}%">
                                                                    </div>
                                                                </div>
                                                                <small class="text-${achievementColor}">${target.overall_achievement}%</small>
                                                            </td>
                                                            <td>${statusBadge}</td>
                                                            <td>
                                                                <div class="btn-group btn-group-sm">
                                                                    <button class="btn btn-info btn-sm" onclick="viewProgress(${target.id})" title="View Progress">
                                                                        <i class="fa fa-chart-line"></i>
                                                                    </button>
                                                                    <button class="tc-action btn btn-warning btn-sm" onclick="editTarget(${target.id})" title="Edit" aria-label="Edit" data-action="edit"><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i></button>
                                                                    <button class="tc-action btn btn-danger btn-sm" onclick="deleteTarget(${target.id})" title="Delete" aria-label="Delete" data-action="delete"><i class="fa-solid fa-trash-can" aria-hidden="true"></i></button>
                                                                </div>
                                                            </td>
                                                        </tr>`;
                    });
                }
                $('#targets-tbody').html(html);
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
                    } else if (i === pagination.current_page - 3 || i === pagination.current_page + 3) {
                        html += `<li class="page-item disabled"><span class="page-link">...</span></li>`;
                    }
                }

                if (pagination.current_page < pagination.last_page) {
                    html += `<li class="page-item"><a class="page-link" href="#" onclick="changePage(${pagination.current_page + 1}); return false;">Next</a></li>`;
                }

                $('#pagination-links').html(html);
            }

            function changePage(page) {
                currentPage = page;
                loadTargets();
            }

            function openCreateTargetModal() {
                $('#target-form')[0].reset();
                $('#target-id').val('');
                $('#targetModalLabel').text('Create Target');
                $('#team-select-wrapper, #user-select-wrapper').hide();
                targetModal.show();
            }

            function editTarget(id) {
                $.ajax({
                    url: `{{ route('admin.targets.index') }}/${id}`,
                    method: 'GET',
                    success: function (response) {
                        if (response.success) {
                            const target = response.data;
                            $('#target-id').val(target.id);
                            $('#targetModalLabel').text('Edit Target');
                            $('#target-type').val(target.target_type).trigger('change');
                            $('#period-type').val(target.period_type);

                            if (target.target_type === 'team') {
                                $('#target-team-id').val(target.team_id);
                            } else if (target.target_type === 'individual') {
                                $('#target-user-id').val(target.user_id);
                            }

                            // Format dates for input[type="date"]
                            $('#start-date').val(target.start_date.split('T')[0]);
                            $('#end-date').val(target.end_date.split('T')[0]);

                            $('#target-leads').val(target.target_leads);
                            $('#target-conversions').val(target.target_conversions);
                            $('#target-revenue').val(target.target_revenue);

                            targetModal.show();
                        }
                    },
                    error: function () {
                        showToast('Error loading target data', 'danger');
                    }
                });
            }

            function deleteTarget(id) {
                Swal.fire({
                    title: 'Are you sure?',
                    text: "You won't be able to revert this!",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#16C7F9',
                    cancelButtonColor: '#FC4438',
                    confirmButtonText: 'Yes, delete it!',
                    cancelButtonText: 'No, cancel!',
                    reverseButtons: true
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.ajax({
                            url: `{{ route('admin.targets.index') }}/${id}`,
                            method: 'DELETE',
                            headers: {
                                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                            },
                            success: function (response) {
                                if (response.success) {
                                    Swal.fire(
                                        'Deleted!',
                                        response.message,
                                        'success'
                                    );
                                    loadTargets();
                                } else {
                                    showToast(response.message, 'danger');
                                }
                            },
                            error: function (xhr) {
                                const message = xhr.responseJSON?.message || 'Error deleting target';
                                showToast(message, 'danger');
                            }
                        });
                    }
                });
            }

            function viewProgress(id) {
                $.ajax({
                    url: `{{ route('admin.targets.index') }}/${id}/progress`,
                    method: 'GET',
                    success: function (response) {
                        if (response.success) {
                            renderProgressModal(response.data);
                            progressModal.show();
                        }
                    },
                    error: function () {
                        showToast('Error loading progress', 'error');
                    }
                });
            }

            function renderProgressModal(data) {
                let html = `
                                                                                    <div class="row">
                                                                                        <div class="col-md-12 mb-3">
                                                                                            <h6>${data.target_name} - ${data.period_type}</h6>
                                                                                            <p class="text-muted">${data.start_date} to ${data.end_date} (${data.days_remaining} days remaining)</p>
                                                                                        </div>
                                                                                    </div>
                                                                                    <div class="row">
                                                                                        <div class="col-md-4">
                                                                                            <div class="card">
                                                                                                <div class="card-body text-center">
                                                                                                    <h6>Leads</h6>
                                                                                                    <h3>${data.leads.achieved}/${data.leads.target}</h3>
                                                                                                    <div class="progress">
                                                                                                        <div class="progress-bar" style="width: ${data.leads.percentage}%">${data.leads.percentage}%</div>
                                                                                                    </div>
                                                                                                </div>
                                                                                            </div>
                                                                                        </div>
                                                                                        <div class="col-md-4">
                                                                                            <div class="card">
                                                                                                <div class="card-body text-center">
                                                                                                    <h6>Conversions</h6>
                                                                                                    <h3>${data.conversions.achieved}/${data.conversions.target}</h3>
                                                                                                    <div class="progress">
                                                                                                        <div class="progress-bar" style="width: ${data.conversions.percentage}%">${data.conversions.percentage}%</div>
                                                                                                    </div>
                                                                                                </div>
                                                                                            </div>
                                                                                        </div>
                                                                                        <div class="col-md-4">
                                                                                            <div class="card">
                                                                                                <div class="card-body text-center">
                                                                                                    <h6>Revenue</h6>
                                                                                                    <h3>₹${data.revenue.achieved.toLocaleString()}/₹${data.revenue.target.toLocaleString()}</h3>
                                                                                                    <div class="progress">
                                                                                                        <div class="progress-bar" style="width: ${data.revenue.percentage}%">${data.revenue.percentage}%</div>
                                                                                                    </div>
                                                                                                </div>
                                                                                            </div>
                                                                                        </div>
                                                                                    </div>
                                                                                    <div class="row mt-3">
                                                                                        <div class="col-md-12">
                                                                                            <div class="alert alert-${data.is_achieved ? 'success' : 'info'}">
                                                                                                <strong>Overall Achievement: ${data.overall_achievement}%</strong>
                                                                                                ${data.is_achieved ? '<br>🎉 Target Achieved!' : ''}
                                                                                            </div>
                                                                                        </div>
                                                                                    </div>
                                                                                `;
                $('#progress-modal-content').html(html);
            }

            function saveTarget() {
                const formData = {
                    target_type: $('#target-type').val(),
                    period_type: $('#period-type').val(),
                    team_id: $('#target-team-id').val() || null,
                    user_id: $('#target-user-id').val() || null,
                    start_date: $('#start-date').val(),
                    end_date: $('#end-date').val(),
                    target_leads: $('#target-leads').val(),
                    target_conversions: $('#target-conversions').val(),
                    target_revenue: $('#target-revenue').val()
                };

                const id = $('#target-id').val();
                const url = id ? `{{ route('admin.targets.index') }}/${id}` : '{{ route("admin.targets.store") }}';
                const method = id ? 'PUT' : 'POST';

                $.ajax({
                    url: url,
                    method: method,
                    data: formData,
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    success: function (response) {
                        if (response.success) {
                            showToast(response.message, 'success');
                            targetModal.hide();
                            loadTargets();
                        }
                    },
                    error: function (xhr) {
                        const errors = xhr.responseJSON?.errors;
                        if (errors) {
                            let errorMsg = Object.values(errors).flat().join('<br>');
                            showToast(errorMsg, 'danger');
                        } else {
                            const message = xhr.responseJSON?.message || 'Error saving target';
                            showToast(message, 'danger');
                        }
                    }
                });
            }

            function showToast(message, type = 'success') {
                $.notify({
                    title: type === 'success' ? 'Success' : 'Error',
                    message: message
                }, {
                    type: type,
                    allow_dismiss: true,
                    newest_on_top: true,
                    mouse_over: true,
                    showProgressbar: false,
                    spacing: 10,
                    timer: 2000,
                    placement: {
                        from: 'top',
                        align: 'right'
                    },
                    offset: {
                        x: 30,
                        y: 30
                    },
                    delay: 1000,
                    z_index: 10000,
                    animate: {
                        enter: 'animated bounceInDown',
                        exit: 'animated bounceOutUp'
                    }
                });
            }
        </script>
    @endpush
@endsection