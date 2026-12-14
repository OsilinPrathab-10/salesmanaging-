@extends('layouts.master')

@section('main_content')
    <div class="container-fluid">
        <div class="page-title">
            <div class="row">
                <div class="col-6">
                    <h3>SLA Configurations</h3>
                </div>
                <div class="col-6">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}"><i data-feather="home"></i></a>
                        </li>
                        <li class="breadcrumb-item">SLA</li>
                        <li class="breadcrumb-item active">Configurations</li>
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
                            <h5>SLA Configurations</h5>
                            <button class="btn btn-primary btn-sm" id="create-sla-btn">
                                <i class="fa fa-plus"></i> Add New SLA
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <!-- Filters -->
                        <div class="row mb-3">
                            <div class="col-md-4">
                                <select class="form-select form-select-sm" id="filter-campaign">
                                    <option value="">All Campaigns</option>
                                    @foreach($campaigns as $campaign)
                                        <option value="{{ $campaign->id }}">{{ $campaign->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2">
                                <button class="btn btn-sm btn-secondary" id="reset-filters">
                                    <i class="fa fa-refresh"></i> Reset
                                </button>
                            </div>
                        </div>

                        <!-- SLA Table -->
                        <div class="table-responsive">
                            <table class="table table-hover" id="sla-table">
                                <thead>
                                    <tr>
                                        <th>S.No.</th>
                                        <th>Campaign</th>
                                        <th>First Contact</th>
                                        <th>Follow-Up</th>
                                        <th>Max Follow-Ups</th>
                                        <th>Escalation</th>
                                        <th>Escalate To</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="sla-tbody">
                                    <tr>
                                        <td colspan="8" class="text-center py-4">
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

    <!-- Create/Edit SLA Modal -->
    <div class="modal fade" id="slaModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="slaModalLabel">Create SLA Configuration</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="sla-form">
                    <div class="modal-body">
                        <input type="hidden" id="sla-id">

                        <div class="mb-3">
                            <label class="form-label">Campaign (Optional)</label>
                            <select class="form-select" id="campaign-id">
                                <option value="">Default SLA (All Campaigns)</option>
                                @foreach($campaigns as $campaign)
                                    <option value="{{ $campaign->id }}">{{ $campaign->name }}</option>
                                @endforeach
                            </select>
                            <small class="text-muted">Leave empty for default SLA applied to all campaigns</small>
                        </div>

                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label">First Contact (Hours) <span class="text-danger">*</span></label>
                                <input type="number" class="form-control" id="first-contact-hours" min="1" max="168"
                                    required>
                                <small class="text-muted">Time to make first contact</small>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Follow-Up (Hours) <span class="text-danger">*</span></label>
                                <input type="number" class="form-control" id="follow-up-hours" min="1" max="168" required>
                                <small class="text-muted">Time between follow-ups</small>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Max Follow-Ups <span class="text-danger">*</span></label>
                                <input type="number" class="form-control" id="max-follow-ups" min="1" max="20" required>
                            </div>
                        </div>

                        <hr>
                        <h6>Escalation Settings</h6>

                        <div class="mb-3">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="escalation-enabled" checked>
                                <label class="form-check-label" for="escalation-enabled">Enable Escalation</label>
                            </div>
                        </div>

                        <div id="escalation-settings">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Escalate After (Hours)</label>
                                    <input type="number" class="form-control" id="escalation-after-hours" min="1">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Escalate To User</label>
                                    <select class="form-select" id="escalate-to-user-id">
                                        <option value="">Select user...</option>
                                        @foreach($users as $user)
                                            <option value="{{ $user->id }}">{{ $user->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>

                        <hr>
                        <h6>Notifications</h6>

                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="notify-manager" checked>
                                <label class="form-check-label" for="notify-manager">Notify Manager on Violations</label>
                            </div>
                        </div>

                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="notify-admin">
                                <label class="form-check-label" for="notify-admin">Notify Admin on Violations</label>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Configuration</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @push('styles')
        <link rel="stylesheet" type="text/css" href="{{ asset('assets/css/vendors/sweetalert2.css') }}">
    @endpush

    @push('scripts')
        <script src="{{ asset('assets/js/sweet-alert/sweetalert.min.js') }}"></script>
        <script>
            let currentPage = 1;
            let slaModal;

            $(document).ready(function () {
                slaModal = new bootstrap.Modal(document.getElementById('slaModal'));
                loadSLAs();

                $('#filter-campaign').on('change', function () {
                    currentPage = 1;
                    loadSLAs();
                });

                $('#reset-filters').on('click', function () {
                    $('#filter-campaign').val('');
                    currentPage = 1;
                    loadSLAs();
                });

                $('#create-sla-btn').on('click', function () {
                    openCreateModal();
                });

                $('#escalation-enabled').on('change', function () {
                    $('#escalation-settings').toggle(this.checked);
                });

                $('#sla-form').on('submit', function (e) {
                    e.preventDefault();
                    saveSLA();
                });
            });

            function loadSLAs() {
                $.ajax({
                    url: '{{ route("admin.sla.configurations.index") }}',
                    method: 'GET',
                    data: {
                        campaign_id: $('#filter-campaign').val(),
                        page: currentPage
                    },
                    success: function (response) {
                        if (response.success) {
                            renderTable(response.data, response.pagination);
                            renderPagination(response.pagination);
                        }
                    },
                    error: function () {
                        showToast('Error loading SLA configurations', 'danger');
                    }
                });
            }

            function renderTable(slas, pagination) {
                let html = '';
                if (slas.length === 0) {
                    html = '<tr><td colspan="8" class="text-center py-4">No SLA configurations found</td></tr>';
                } else {
                    slas.forEach(function (sla, index) {
                        const serialNumber = (pagination.current_page - 1) * pagination.per_page + index + 1;
                        html += `<tr>
                                    <td>${serialNumber}</td>
                                    <td>${sla.campaign_name}</td>
                                    <td>${sla.first_contact_hours}h</td>
                                    <td>${sla.follow_up_hours}h</td>
                                    <td>${sla.max_follow_ups}</td>
                                    <td>${sla.escalation_enabled ? '<span class="badge badge-success">Enabled (' + sla.escalation_after_hours + 'h)</span>' : '<span class="badge badge-secondary">Disabled</span>'}</td>
                                    <td>${sla.escalate_to_user || 'N/A'}</td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <button class="tc-action btn btn-warning btn-sm" onclick="editSLA(${sla.id})" title="Edit" aria-label="Edit" data-action="edit"><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i></button>
                                            <button class="btn btn-info btn-sm" onclick="duplicateSLA(${sla.id})" title="Duplicate">
                                                <i class="fa fa-copy"></i>
                                            </button>
                                            <button class="tc-action btn btn-danger btn-sm" onclick="deleteSLA(${sla.id})" title="Delete" aria-label="Delete" data-action="delete"><i class="fa-solid fa-trash-can" aria-hidden="true"></i></button>
                                        </div>
                                    </td>
                                </tr>`;
                    });
                }
                $('#sla-tbody').html(html);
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
                loadSLAs();
            }

            function openCreateModal() {
                $('#sla-form')[0].reset();
                $('#sla-id').val('');
                $('#slaModalLabel').text('Create SLA Configuration');
                $('#escalation-settings').show();
                slaModal.show();
            }

            function editSLA(id) {
                $.ajax({
                    url: `{{ route('admin.sla.configurations.index') }}/${id}`,
                    method: 'GET',
                    success: function (response) {
                        if (response.success) {
                            const sla = response.data;
                            $('#sla-id').val(sla.id);
                            $('#slaModalLabel').text('Edit SLA Configuration');
                            $('#campaign-id').val(sla.campaign_id);
                            $('#first-contact-hours').val(sla.first_contact_hours);
                            $('#follow-up-hours').val(sla.follow_up_hours);
                            $('#max-follow-ups').val(sla.max_follow_ups);
                            $('#escalation-enabled').prop('checked', sla.escalation_enabled).trigger('change');
                            $('#escalation-after-hours').val(sla.escalation_after_hours);
                            $('#escalate-to-user-id').val(sla.escalate_to_user_id);
                            $('#notify-manager').prop('checked', sla.notify_manager);
                            $('#notify-admin').prop('checked', sla.notify_admin);
                            slaModal.show();
                        }
                    },
                    error: function () {
                        showToast('Error loading SLA configuration', 'danger');
                    }
                });
            }

            function duplicateSLA(id) {
                Swal.fire({
                    title: 'Duplicate SLA Configuration?',
                    text: "This will create a copy of this SLA configuration",
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#16C7F9',
                    cancelButtonColor: '#FC4438',
                    confirmButtonText: 'Yes, duplicate it!',
                    cancelButtonText: 'Cancel',
                    reverseButtons: true
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.ajax({
                            url: `{{ route('admin.sla.configurations.index') }}/${id}/duplicate`,
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                            },
                            success: function (response) {
                                if (response.success) {
                                    showToast(response.message, 'success');
                                    loadSLAs();
                                }
                            },
                            error: function (xhr) {
                                const message = xhr.responseJSON?.message || 'Error duplicating SLA';
                                showToast(message, 'danger');
                            }
                        });
                    }
                });
            }

            function deleteSLA(id) {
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
                            url: `{{ route('admin.sla.configurations.index') }}/${id}`,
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
                                    loadSLAs();
                                }
                            },
                            error: function (xhr) {
                                const message = xhr.responseJSON?.message || 'Error deleting SLA';
                                showToast(message, 'danger');
                            }
                        });
                    }
                });
            }

            function saveSLA() {
                const formData = {
                    campaign_id: $('#campaign-id').val() || null,
                    first_contact_hours: $('#first-contact-hours').val(),
                    follow_up_hours: $('#follow-up-hours').val(),
                    max_follow_ups: $('#max-follow-ups').val(),
                    escalation_enabled: $('#escalation-enabled').is(':checked'),
                    escalation_after_hours: $('#escalation-after-hours').val(),
                    escalate_to_user_id: $('#escalate-to-user-id').val() || null,
                    notify_manager: $('#notify-manager').is(':checked'),
                    notify_admin: $('#notify-admin').is(':checked'),
                };

                const id = $('#sla-id').val();
                const url = id
                    ? `{{ route('admin.sla.configurations.index') }}/${id}`
                    : '{{ route("admin.sla.configurations.store") }}';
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
                            slaModal.hide();
                            loadSLAs();
                        }
                    },
                    error: function (xhr) {
                        const errors = xhr.responseJSON?.errors;
                        if (errors) {
                            let errorMsg = Object.values(errors).flat().join('<br>');
                            showToast(errorMsg, 'danger');
                        } else {
                            const message = xhr.responseJSON?.message || 'Error saving SLA configuration';
                            showToast(message, 'danger');
                        }
                    }
                });
            }

            function showToast(message, type = 'success') {
                $.notify({
                    title: type === 'success' ? 'Success' : type === 'danger' ? 'Error' : 'Info',
                    message: message
                }, {
                    type: type,
                    allow_dismiss: true,
                    newest_on_top: true,
                    mouse_over: true,
                    showProgressbar: false,
                    spacing: 10,
                    timer: 3000,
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