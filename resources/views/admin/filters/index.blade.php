@extends('layouts.master')

@section('main_content')
    <div class="container-fluid">
        <div class="page-title">
            <div class="row">
                <div class="col-6">
                    <h3>Lead Filters</h3>
                </div>
                <div class="col-6">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}"><i data-feather="home"></i></a>
                        </li>
                        <li class="breadcrumb-item">Lead Options</li>
                        <li class="breadcrumb-item active">Lead Filters</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    @push('styles')
        <style>
            .select2-container--default .select2-selection--multiple {
                border: 1px solid #ced4da !important;
                border-radius: 6px !important;
                min-height: 38px !important;
                background-color: #fff !important;
            }

            .select2-container--default.select2-container--focus .select2-selection--multiple {
                border-color: #7366ff !important;
                outline: 0 !important;
                box-shadow: 0 0 0 0.25rem rgba(115, 102, 255, 0.25) !important;
            }

            .select2-container--default .select2-selection--multiple .select2-selection__choice {
                background-color: #7366ff !important;
                border: none !important;
                color: #fff !important;
                border-radius: 4px !important;
                margin-top: 6px !important;
                padding: 2px 10px !important;
                font-size: 12px !important;
                line-height: normal !important;
                display: flex !important;
                align-items: center !important;
                gap: 5px !important;
            }

            .select2-container--default .select2-selection--multiple .select2-selection__choice__remove {
                color: #fff !important;
                margin-right: 0 !important;
                border: none !important;
                font-weight: normal !important;
                order: 2 !important;
                padding: 0 !important;
            }

            .select2-container--default .select2-selection--multiple .select2-selection__choice__remove:hover {
                background-color: transparent !important;
                color: #fff !important;
            }

            .select2-container--default .select2-selection--multiple .select2-search__field {
                margin-top: 7px !important;
            }
        </style>
    @endpush

    <div class="container-fluid">
        <div class="row">
            <div class="col-sm-12">
                <div class="card">
                    <div class="card-header pb-0">
                        <div class="d-flex justify-content-between align-items-center">
                            <h5>Filter Management</h5>
                            <button class="btn btn-primary btn-sm" id="create-btn">
                                <i class="fa fa-plus"></i> Create New Filter
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <!-- Filters -->
                        <div class="row mb-3">
                            <div class="col-md-3">
                                <select class="form-select form-select-sm" id="filter-type">
                                    <option value="">All Types</option>
                                    <option value="global">Global Filters</option>
                                    <option value="personal">Personal Filters</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <select class="form-select form-select-sm" id="filter-status">
                                    <option value="">All Status</option>
                                    <option value="active">Active</option>
                                    <option value="inactive">Inactive</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <input type="text" class="form-control form-control-sm" id="filter-search"
                                    placeholder="Search filters...">
                            </div>
                            <div class="col-md-2">
                                <button class="btn btn-sm btn-secondary w-100" id="reset-filters">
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
                                        <th>Type</th>
                                        <th>Conditions</th>
                                        <th>Created By</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="table-body">
                                    <tr>
                                        <td colspan="7" class="text-center py-4">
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
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalLabel">Create Filter</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="form">
                    <div class="modal-body">
                        <input type="hidden" id="filter-id">

                        <!-- Basic Info -->
                        <div class="row">
                            <div class="col-md-8">
                                <div class="mb-3">
                                    <label class="form-label">Filter Name <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="name" required
                                        placeholder="e.g., High Priority Facebook Leads">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">Sort Order</label>
                                    <input type="number" class="form-control" id="sort_order" value="0">
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Group Title <small class="text-muted">(Optional)</small></label>
                            <input type="text" class="form-control" id="group_title" maxlength="100"
                                placeholder="e.g., Source, Priority, Status">
                            <small class="text-muted">Group similar filters together for better organization</small>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" id="description" rows="2"
                                placeholder="Optional description"></textarea>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="is_global">
                                    <label class="form-check-label" for="is_global">
                                        <strong>Global Filter</strong> <small class="text-muted">(Available to all
                                            users)</small>
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="is_active" checked>
                                    <label class="form-check-label" for="is_active">Active</label>
                                </div>
                            </div>
                        </div>

                        <hr>
                        <h6 class="mb-3">Filter Conditions</h6>

                        <div class="row">
                            <!-- Status Filter -->
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Lead Status</label>
                                <select class="form-select select2-multi" id="condition_status" multiple="multiple">
                                    <!-- Will be populated dynamically -->
                                </select>
                            </div>

                            <!-- Campaign Filter -->
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Campaigns</label>
                                <select class="form-select select2-multi" id="condition_campaign_id" multiple="multiple">
                                    <!-- Will be populated dynamically -->
                                </select>
                            </div>
                        </div>

                        <div class="row">
                            <!-- Product Filter -->
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Products</label>
                                <select class="form-select select2-multi" id="condition_product_id" multiple="multiple">
                                    <!-- Will be populated dynamically -->
                                </select>
                            </div>

                            <!-- Priority Filter -->
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Priority</label>
                                <div class="d-flex flex-wrap gap-2 mt-2">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="priority_high" value="high">
                                        <label class="form-check-label" for="priority_high">High</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="priority_medium" value="medium">
                                        <label class="form-check-label" for="priority_medium">Medium</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="priority_low" value="low">
                                        <label class="form-check-label" for="priority_low">Low</label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Source Platform -->
                        <div class="mb-3">
                            <label class="form-label">Source Platform</label>
                            <div class="d-flex flex-wrap gap-3 mt-1">
                                <div class="form-check">
                                    <input class="form-check-input source-platform-check" type="checkbox" value="facebook"
                                        id="source_facebook">
                                    <label class="form-check-label" for="source_facebook">Facebook</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input source-platform-check" type="checkbox" value="instagram"
                                        id="source_instagram">
                                    <label class="form-check-label" for="source_instagram">Instagram</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input source-platform-check" type="checkbox" value="google"
                                        id="source_google">
                                    <label class="form-check-label" for="source_google">Google</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input source-platform-check" type="checkbox" value="whatsapp"
                                        id="source_whatsapp">
                                    <label class="form-check-label" for="source_whatsapp">WhatsApp</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input source-platform-check" type="checkbox"
                                        value="landing_page" id="source_landing_page">
                                    <label class="form-check-label" for="source_landing_page">Landing Page</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input source-platform-check" type="checkbox" value="website"
                                        id="source_website">
                                    <label class="form-check-label" for="source_website">Website</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input source-platform-check" type="checkbox" value="referral"
                                        id="source_referral">
                                    <label class="form-check-label" for="source_referral">Referral</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input source-platform-check" type="checkbox" value="other"
                                        id="source_other">
                                    <label class="form-check-label" for="source_other">Other</label>
                                </div>
                            </div>
                        </div>



                        <!-- Date Range -->
                        <div class="mb-3">
                            <label class="form-label">Date Range</label>
                            <div class="row">
                                <div class="col-md-4">
                                    <select class="form-select form-select-sm" id="date_range_field">
                                        <option value="">None</option>
                                        <option value="created_at">Created Date</option>
                                        <option value="updated_at">Updated Date</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <input type="date" class="form-control form-control-sm" id="date_range_start"
                                        placeholder="Start Date">
                                </div>
                                <div class="col-md-4">
                                    <input type="date" class="form-control form-control-sm" id="date_range_end"
                                        placeholder="End Date">
                                </div>
                            </div>
                        </div>

                        <!-- Additional Filters -->
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="has_follow_up">
                                    <label class="form-check-label" for="has_follow_up">Has Follow-up</label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="is_overdue">
                                    <label class="form-check-label" for="is_overdue">Overdue (No follow-up in 48h)</label>
                                </div>
                            </div>
                        </div>

                        <!-- Preview -->
                        <div class="mt-3 p-3 bg-light rounded">
                            <div class="d-flex justify-content-between align-items-center">
                                <span><strong>Preview:</strong> <span id="preview-count">-</span> leads match this
                                    filter</span>
                                <button type="button" class="btn btn-sm btn-info" id="preview-btn">
                                    <i class="fa fa-eye"></i> Preview Results
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Filter</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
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
                    z_index: 2000,
                    delay: 3000,
                    timer: 1000,
                    animate: {
                        enter: 'animated fadeInRight',
                        exit: 'animated fadeOutRight'
                    }
                });
            }

            let currentPage = 1;
            let leadStatuses = [];
            let campaigns = [];
            let products = [];

            $(document).ready(function () {
                loadData();
                loadFormOptions();

                $('#filter-type, #filter-status, #filter-search').on('change keyup', debounce(function () {
                    currentPage = 1;
                    loadData();
                }, 500));

                $('#reset-filters').on('click', function () {
                    $('#filter-type, #filter-status, #filter-search').val('');
                    currentPage = 1;
                    loadData();
                });

                $('#create-btn').on('click', openCreateModal);
                $('#form').on('submit', function (e) {
                    e.preventDefault();
                    save();
                });

                $('#preview-btn').on('click', previewFilter);

                // Initialize Select2
                $('.select2-multi').select2({
                    dropdownParent: $('#formModal'),
                    placeholder: "Select options",
                    allowClear: true,
                    width: '100%'
                });
            });

            function loadFormOptions() {
                // Load lead statuses
                $.get('{{ route("admin.lead-statuses.index") }}', { ajax: 1, all: 1 }, function (response) {
                    if (response.success) {
                        leadStatuses = response.data;
                        let html = '';
                        leadStatuses.forEach(status => {
                            html += `<option value="${status.id}">${status.name}</option>`;
                        });
                        $('#condition_status').html(html).trigger('change');
                    }
                });

                // Load campaigns
                $.get('{{ route("admin.campaigns.index") }}', { ajax: 1, all: 1 }, function (response) {
                    if (response.success) {
                        campaigns = response.data;
                        let html = '';
                        campaigns.forEach(campaign => {
                            html += `<option value="${campaign.id}">${campaign.campaign_id}</option>`;
                        });
                        $('#condition_campaign_id').html(html).trigger('change');
                    }
                });

                // Load products
                $.get('{{ route("admin.products.index") }}', { ajax: 1, all: 1 }, function (response) {
                    if (response.success) {
                        products = response.data;
                        let html = '';
                        products.forEach(product => {
                            html += `<option value="${product.id}">${product.name}</option>`;
                        });
                        $('#condition_product_id').html(html).trigger('change');
                    }
                });
            }

            function loadData() {
                $.ajax({
                    url: '{{ route("admin.filters.index") }}',
                    method: 'GET',
                    data: {
                        type: $('#filter-type').val(),
                        status: $('#filter-status').val(),
                        search: $('#filter-search').val(),
                        page: currentPage,
                        ajax: 1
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
                    html = '<tr><td colspan="7" class="text-center py-4">No filters found</td></tr>';
                } else {
                    items.forEach(function (item, index) {
                        const typeBadge = item.is_global ? 'badge-primary' : 'badge-info';
                        const typeText = item.is_global ? 'Global' : 'Personal';
                        const statusBadge = item.is_active ? 'badge-success' : 'badge-secondary';
                        const statusText = item.is_active ? 'Active' : 'Inactive';
                        const createdBy = item.creator ? item.creator.name : 'System';

                        const serialNumber = (pagination.current_page - 1) * pagination.per_page + index + 1;

                        html += `<tr>
                                                                                                            <td>${serialNumber}</td>
                                                                                                            <td><strong>${item.name}</strong><br><small class="text-muted">${item.description || ''}</small></td>
                                                                                                            <td><span class="badge ${typeBadge}">${typeText}</span></td>
                                                                                                            <td><small>${item.conditions_summary}</small></td>
                                                                                                            <td>${createdBy}</td>
                                                                                                            <td><span class="badge ${statusBadge}">${statusText}</span></td>
                                                                                                            <td>
                                                                                                                <div class="btn-group btn-group-sm">
                                                                                                                    <button class="tc-action btn btn-info btn-sm" onclick="view(${item.id})" title="View" aria-label="View" data-action="view"><i class="fa-solid fa-eye" aria-hidden="true"></i></button>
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
                $('#filter-id').val('');
                $('#modalLabel').text('Create Filter');
                $('#is_active').prop('checked', true);
                $('.source-platform-check').prop('checked', false);
                $('.select2-multi').val(null).trigger('change');
                $('#preview-count').text('-');
                var modal = new bootstrap.Modal(document.getElementById('formModal'));
                modal.show();
            }

            function view(id) {
                window.location.href = `{{ route('admin.filters.index') }}/${id}`;
            }

            function edit(id) {
                $.get(`{{ route('admin.filters.index') }}/${id}/edit`, { ajax: 1 }, function (response) {
                    if (response.success) {
                        const item = response.data;
                        $('#filter-id').val(item.id);
                        $('#name').val(item.name);
                        $('#description').val(item.description);
                        $('#sort_order').val(item.sort_order);
                        $('#is_global').prop('checked', item.is_global);
                        $('#is_active').prop('checked', item.is_active);

                        // Set conditions
                        const conditions = item.filter_conditions;

                        // Status
                        if (conditions.status) {
                            $('#condition_status').val(conditions.status).trigger('change');
                        } else {
                            $('#condition_status').val(null).trigger('change');
                        }

                        // Priority
                        $('#priority_high, #priority_medium, #priority_low').prop('checked', false);
                        if (conditions.priority) {
                            conditions.priority.forEach(p => {
                                $(`#priority_${p}`).prop('checked', true);
                            });
                        }

                        // Source Platform
                        $('.source-platform-check').prop('checked', false);
                        if (conditions.source_platform) {
                            conditions.source_platform.forEach(val => {
                                $(`.source-platform-check[value="${val}"]`).prop('checked', true);
                            });
                        }

                        // Campaign
                        if (conditions.campaign_id) {
                            $('#condition_campaign_id').val(conditions.campaign_id).trigger('change');
                        } else {
                            $('#condition_campaign_id').val(null).trigger('change');
                        }

                        // Product
                        if (conditions.product_id) {
                            $('#condition_product_id').val(conditions.product_id).trigger('change');
                        } else {
                            $('#condition_product_id').val(null).trigger('change');
                        }

                        // Date Range
                        if (conditions.date_range) {
                            $('#date_range_field').val(conditions.date_range.field || '');
                            $('#date_range_start').val(conditions.date_range.start || '');
                            $('#date_range_end').val(conditions.date_range.end || '');
                        }

                        // Additional
                        $('#has_follow_up').prop('checked', conditions.has_follow_up || false);
                        $('#is_overdue').prop('checked', conditions.is_overdue || false);

                        $('#modalLabel').text('Edit Filter');
                        var modal = new bootstrap.Modal(document.getElementById('formModal'));
                        modal.show();
                    }
                }).fail(function () {
                    showNotify('Error loading filter', 'danger');
                });
            }

            function save() {
                const id = $('#filter-id').val();
                const isEdit = id !== '';

                // Build conditions
                const conditions = {};

                // Status
                const status = $('#condition_status').val();
                if (status && status.length > 0) {
                    conditions.status = status.map(Number);
                }

                // Priority
                const priority = [];
                if ($('#priority_high').is(':checked')) priority.push('high');
                if ($('#priority_medium').is(':checked')) priority.push('medium');
                if ($('#priority_low').is(':checked')) priority.push('low');
                if (priority.length > 0) conditions.priority = priority;

                // Source Platform
                const sourcePlatforms = [];
                $('.source-platform-check:checked').each(function () {
                    sourcePlatforms.push($(this).val());
                });
                if (sourcePlatforms.length > 0) {
                    conditions.source_platform = sourcePlatforms;
                }

                // Campaign
                const campaignId = $('#condition_campaign_id').val();
                if (campaignId && campaignId.length > 0) {
                    conditions.campaign_id = campaignId.map(Number);
                }

                // Product
                const productId = $('#condition_product_id').val();
                if (productId && productId.length > 0) {
                    conditions.product_id = productId.map(Number);
                }

                // Date Range
                const dateField = $('#date_range_field').val();
                if (dateField) {
                    conditions.date_range = {
                        field: dateField,
                        start: $('#date_range_start').val(),
                        end: $('#date_range_end').val()
                    };
                }

                // Additional
                if ($('#has_follow_up').is(':checked')) {
                    conditions.has_follow_up = true;
                }
                if ($('#is_overdue').is(':checked')) {
                    conditions.is_overdue = true;
                }

                const formData = {
                    name: $('#name').val(),
                    group_title: $('#group_title').val(),
                    description: $('#description').val(),
                    is_global: $('#is_global').is(':checked') ? 1 : 0,
                    is_active: $('#is_active').is(':checked') ? 1 : 0,
                    sort_order: $('#sort_order').val(),
                    'conditions': conditions
                };

                const url = isEdit ? `{{ route('admin.filters.index') }}/${id}` : '{{ route("admin.filters.store") }}';
                const method = isEdit ? 'PUT' : 'POST';

                $.ajax({
                    url: url,
                    method: method,
                    data: formData,
                    success: function (response) {
                        if (response.success) {
                            // Close modal first
                            var modalElement = document.getElementById('formModal');
                            var modalInstance = bootstrap.Modal.getInstance(modalElement);
                            if (modalInstance) {
                                modalInstance.hide();
                            }

                            // Show notification after modal is closed
                            setTimeout(function () {
                                showNotify(response.message, 'success');
                            }, 300);

                            // Reload data
                            loadData();
                        }
                    },
                    error: function (xhr) {
                        const errors = xhr.responseJSON?.errors;
                        if (errors) {
                            let errorMsg = Object.values(errors).flat().join(', ');
                            showNotify(errorMsg, 'danger');
                        } else {
                            showNotify('Error saving filter', 'danger');
                        }
                    }
                });
            }

            function previewFilter() {
                // Build conditions (same as save function)
                const conditions = {};
                const status = $('#condition_status').val();
                if (status && status.length > 0) conditions.status = status.map(Number);

                const priority = [];
                if ($('#priority_high').is(':checked')) priority.push('high');
                if ($('#priority_medium').is(':checked')) priority.push('medium');
                if ($('#priority_low').is(':checked')) priority.push('low');
                if (priority.length > 0) conditions.priority = priority;

                const sourcePlatforms = [];
                $('.source-platform-check:checked').each(function () {
                    sourcePlatforms.push($(this).val());
                });
                if (sourcePlatforms.length > 0) conditions.source_platform = sourcePlatforms;

                const campaignId = $('#condition_campaign_id').val();
                if (campaignId && campaignId.length > 0) conditions.campaign_id = campaignId.map(Number);

                const productId = $('#condition_product_id').val();
                if (productId && productId.length > 0) conditions.product_id = productId.map(Number);

                const dateField = $('#date_range_field').val();
                if (dateField) {
                    conditions.date_range = {
                        field: dateField,
                        start: $('#date_range_start').val(),
                        end: $('#date_range_end').val()
                    };
                }

                if ($('#has_follow_up').is(':checked')) conditions.has_follow_up = true;
                if ($('#is_overdue').is(':checked')) conditions.is_overdue = true;

                $.post('{{ route("admin.filters.preview") }}', { conditions: conditions }, function (response) {
                    if (response.success) {
                        $('#preview-count').text(response.count);
                        showNotify(response.message, 'info');
                    }
                }).fail(function () {
                    showNotify('Error previewing filter', 'danger');
                });
            }

            function deleteItem(id) {
                if (confirm('Are you sure you want to delete this filter?')) {
                    $.ajax({
                        url: `{{ route('admin.filters.index') }}/${id}`,
                        method: 'DELETE',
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
                $.post(`{{ route('admin.filters.index') }}/${id}/toggle-active`, function (response) {
                    if (response.success) {
                        showNotify(response.message, 'success');
                        loadData();
                    }
                }).fail(function () {
                    showNotify('Error updating status', 'danger');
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