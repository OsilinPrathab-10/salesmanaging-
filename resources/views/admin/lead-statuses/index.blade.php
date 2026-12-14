@extends('layouts.master')

@section('main_content')
    <div class="container-fluid">
        <div class="page-title">
            <div class="row">
                <div class="col-6">
                    <h3>Lead Statuses</h3>
                </div>
                <div class="col-6">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}"><i data-feather="home"></i></a>
                        </li>
                        <li class="breadcrumb-item">Lead Options</li>
                        <li class="breadcrumb-item active">Lead Statuses</li>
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
                            <h5>Lead Status Management</h5>
                            <button class="btn btn-primary btn-sm" id="create-btn">
                                <i class="fa fa-plus"></i> Add New Status
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <!-- Filters -->
                        <div class="row mb-3">
                            <div class="col-md-3">
                                <select class="form-select form-select-sm" id="filter-status">
                                    <option value="">All Status</option>
                                    <option value="active">Active</option>
                                    <option value="inactive">Inactive</option>
                                </select>
                            </div>
                            <div class="col-md-7">
                                <input type="text" class="form-control form-control-sm" id="filter-search"
                                    placeholder="Search statuses...">
                            </div>
                            <div class="col-md-2">
                                <button class="btn btn-sm btn-secondary" id="reset-filters">
                                    <i class="fa fa-refresh"></i> Reset
                                </button>
                            </div>
                        </div>

                        <!-- Table -->
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>S.No</th>
                                        <th>Name</th>
                                        <th>Slug</th>
                                        <th>Parent</th>
                                        <th>Color</th>
                                        <th>Order</th>
                                        <th>Min Calls</th>
                                        <th>Status</th>
                                        <th>Show Follow-up</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="table-body">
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

    <!-- Create/Edit Modal -->
    <div class="modal fade" id="formModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalLabel">Create Lead Status</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="form">
                    <div class="modal-body">
                        <input type="hidden" id="item-id">

                        <div class="mb-3">
                            <label class="form-label">Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="name" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Parent Status</label>
                            <select class="form-select" id="parent_id">
                                <option value="">None (Top Level)</option>
                            </select>
                            <small class="text-muted">Select if this is a sub-status/reason</small>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Slug</label>
                            <input type="text" class="form-control" id="slug" placeholder="Auto-generated if empty">
                            <small class="text-muted">URL-friendly version of name</small>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Color <span class="text-danger">*</span></label>
                            <input type="color" class="form-control form-control-color" id="color" value="#3498db" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" id="description" rows="2"></textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Display Order</label>
                            <input type="number" class="form-control" id="order" value="0">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Min. Outgoing Calls Required</label>
                            <input type="number" class="form-control" id="min_outgoing_calls" value="0" min="0">
                            <small class="text-muted">Sales users must complete this many outgoing calls to this lead before
                                they can set this status. Set to <strong>0</strong> for no restriction.</small>
                        </div>

                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="is_active" checked>
                            <label class="form-check-label" for="is_active">Active Status</label>
                        </div>

                        <div class="form-check mt-2">
                            <input class="form-check-input" type="checkbox" id="show_followup_update_screen" checked>
                            <label class="form-check-label" for="show_followup_update_screen">Show Follow-up Update Screen (Mobile)</label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            // Setup jQuery AJAX to always send proper headers
            $.ajaxSetup({
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                }
            });

            function showNotify(message, type) {
                $.notify({
                    message: message
                }, {
                    type: type,
                    allow_dismiss: true,
                    newest_on_top: true,
                    placement: {
                        from: 'top',
                        align: 'right'
                    },
                    offset: 20,
                    spacing: 10,
                    z_index: 1031,
                    delay: 3000,
                    timer: 1000,
                    animate: {
                        enter: 'animated fadeInRight',
                        exit: 'animated fadeOutRight'
                    }
                });
            }

            let currentPage = 1;

            $(document).ready(function () {
                loadData();

                $('#filter-status, #filter-search').on('change keyup', debounce(function () {
                    currentPage = 1;
                    loadData();
                }, 500));

                loadParents();

                $('#reset-filters').on('click', function () {
                    $('#filter-status, #filter-search').val('');
                    currentPage = 1;
                    loadData();
                });

                $('#create-btn').on('click', openCreateModal);
                $('#form').on('submit', function (e) {
                    e.preventDefault();
                    save();
                });
            });

            function loadData() {
                $.ajax({
                    url: '{{ route("admin.lead-statuses.index") }}',
                    method: 'GET',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    },
                    data: {
                        status: $('#filter-status').val(),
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
                        showNotify('Error loading data', 'danger');
                    }
                });
            }

            function renderTable(items, pagination) {
                let html = '';
                if (items.length === 0) {
                    html = '<tr><td colspan="9" class="text-center py-4">No lead statuses found</td></tr>';
                } else {
                    items.forEach(function (item, index) {
                        const statusBadge = item.is_active ? 'badge-success' : 'badge-secondary';
                        const statusText = item.is_active ? 'Active' : 'Inactive';
                        const parentName = item.parent ? `<span class="badge badge-light text-dark border">${item.parent.name}</span>` : '<span class="text-muted small">None</span>';
                        const displayName = item.parent_id ? `&nbsp;&nbsp;&mdash; ${item.name}` : `<strong>${item.name}</strong>`;

                        const minCallsBadge = item.min_outgoing_calls > 0
                            ? `<span class="badge badge-warning text-dark" title="Requires ${item.min_outgoing_calls} outgoing call(s)">${item.min_outgoing_calls} call(s)</span>`
                            : `<span class="text-muted small">None</span>`;

                        const currentPage = (pagination && pagination.current_page) ? pagination.current_page : 1;
                        const perPage = (pagination && pagination.per_page) ? pagination.per_page : items.length;
                        const serialNumber = (currentPage - 1) * perPage + index + 1;

                        html += `<tr>
                                                                    <td>${serialNumber}</td>
                                                                    <td>${displayName}</td>
                                                                    <td><code>${item.slug}</code></td>
                                                                    <td>${parentName}</td>
                                                                    <td><span class="badge" style="background-color: ${item.color}; color: white;">${item.color}</span></td>
                                                                    <td>${item.order}</td>
                                                                    <td>${minCallsBadge}</td>
                                                                    <td><span class="badge ${statusBadge}">${statusText}</span></td>
                                                                    <td>
                                                                        <span class="badge ${item.show_followup_update_screen ? 'badge-info' : 'badge-light text-dark border'}">
                                                                            ${item.show_followup_update_screen ? 'Yes' : 'No'}
                                                                        </span>
                                                                    </td>
                                                                    <td>
                                                                        <div class="btn-group btn-group-sm">
                                                                            <button class="tc-action btn btn-warning btn-sm" onclick="edit(${item.id})" title="Edit" aria-label="Edit" data-action="edit"><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i></button>
                                                                            <button class="btn btn-${item.is_active ? 'secondary' : 'success'} btn-sm" onclick="toggleStatus(${item.id})" title="Toggle Status">
                                                                                <i class="fa fa-${item.is_active ? 'eye-slash' : 'eye'}"></i>
                                                                            </button>
                                                                            <button class="tc-action btn btn-danger btn-sm" onclick="deleteItem(${item.id})" title="Delete" aria-label="Delete" data-action="delete"><i class="fa-solid fa-trash-can" aria-hidden="true"></i></button>
                                                                        </div>
                                                                    </td>
                                                                </tr>`;
                    });
                }
                $('#table-body').html(html);
            }

            function renderPagination(pagination) {
                if (!pagination) {
                    $('#pagination-info').html('');
                    $('#pagination-links').html('');
                    return;
                }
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
                loadData();
            }

            function openCreateModal() {
                $('#form')[0].reset();
                $('#item-id').val('');
                $('#modalLabel').text('Create Lead Status');
                $('#is_active').prop('checked', true);
                $('#show_followup_update_screen').prop('checked', true);
                $('#color').val('#3498db');
                var modal = new bootstrap.Modal(document.getElementById('formModal'));
                modal.show();
            }

            function edit(id) {
                $.ajax({
                    url: `{{ route('admin.lead-statuses.index') }}/${id}`,
                    method: 'GET',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    },
                    success: function (response) {
                        if (response.success) {
                            const item = response.data;
                            $('#item-id').val(item.id);
                            $('#name').val(item.name);
                            $('#slug').val(item.slug);
                            $('#parent_id').val(item.parent_id || '');
                            $('#color').val(item.color);
                            $('#description').val(item.description);
                            $('#order').val(item.order);
                            $('#min_outgoing_calls').val(item.min_outgoing_calls ?? 0);
                            $('#is_active').prop('checked', item.is_active);
                            $('#show_followup_update_screen').prop('checked', item.show_followup_update_screen);
                            $('#modalLabel').text('Edit Lead Status');
                            var modal = new bootstrap.Modal(document.getElementById('formModal'));
                            modal.show();
                        }
                    },
                    error: function () {
                        showNotify('Error loading data', 'danger');
                    }
                });
            }

            function save() {
                const id = $('#item-id').val();
                const isEdit = id !== '';

                const formData = {
                    name: $('#name').val(),
                    slug: $('#slug').val(),
                    parent_id: $('#parent_id').val(),
                    color: $('#color').val(),
                    description: $('#description').val(),
                    order: $('#order').val(),
                    min_outgoing_calls: $('#min_outgoing_calls').val(),
                    is_active: $('#is_active').is(':checked') ? 1 : 0,
                    show_followup_update_screen: $('#show_followup_update_screen').is(':checked') ? 1 : 0,
                };

                const url = isEdit ? `{{ route('admin.lead-statuses.index') }}/${id}` : '{{ route("admin.lead-statuses.store") }}';
                const method = isEdit ? 'PUT' : 'POST';

                $.ajax({
                    url: url,
                    method: method,
                    data: formData,
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    success: function (response) {
                        if (response.success) {
                            showNotify(response.message, 'success');
                            $('#formModal').modal('hide');
                            loadData();
                        }
                    },
                    error: function (xhr) {
                        const errors = xhr.responseJSON?.errors;
                        if (errors) {
                            let errorMsg = Object.values(errors).flat().join(', ');
                            showNotify(errorMsg, 'danger');
                        } else {
                            showNotify('Error saving data', 'danger');
                        }
                    }
                });
            }

            function deleteItem(id) {
                if (confirm('Are you sure you want to delete this lead status? This will fail if any leads are using this status.')) {
                    $.ajax({
                        url: `{{ route('admin.lead-statuses.index') }}/${id}`,
                        method: 'DELETE',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                        },
                        success: function (response) {
                            if (response.success) {
                                showNotify(response.message, 'success');
                                loadData();
                            }
                        },
                        error: function (xhr) {
                            showNotify(xhr.responseJSON?.message || 'Error deleting', 'danger');
                        }
                    });
                }
            }

            function toggleStatus(id) {
                $.ajax({
                    url: `{{ route('admin.lead-statuses.index') }}/${id}/toggle`,
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    success: function (response) {
                        if (response.success) {
                            showNotify(response.message, 'success');
                            loadData();
                        }
                    },
                    error: function () {
                        showNotify('Error updating status', 'danger');
                    }
                });
            }

            function loadParents() {
                $.ajax({
                    url: '{{ route("admin.lead-statuses.parents") }}',
                    method: 'GET',
                    success: function (response) {
                        if (response.success) {
                            let html = '<option value="">None (Top Level)</option>';
                            response.data.forEach(function (parent) {
                                html += `<option value="${parent.id}">${parent.name}</option>`;
                            });
                            $('#parent_id').html(html);
                        }
                    }
                });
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
    @endpush
@endsection