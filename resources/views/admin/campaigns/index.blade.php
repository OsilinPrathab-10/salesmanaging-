@extends('layouts.master')

@section('main_content')
    <div class="container-fluid">
        <div class="page-title">
            <div class="row">
                <div class="col-6">
                    <h3>Campaigns</h3>
                </div>
                <div class="col-6">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}"><i data-feather="home"></i></a>
                        </li>
                        <li class="breadcrumb-item active">Campaigns</li>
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
                            <h5>Campaign Management</h5>
                            <button class="btn btn-primary btn-sm" id="create-campaign-btn">
                                <i class="fa fa-plus"></i> Add New Campaign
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
                                    <option value="paused">Paused</option>
                                    <option value="completed">Completed</option>
                                </select>
                            </div>
                            <div class="col-md-5">
                                <input type="text" class="form-control form-control-sm" id="filter-search"
                                    placeholder="Search campaigns...">
                            </div>
                            <div class="col-md-2">
                                <button class="btn btn-sm btn-secondary" id="reset-filters">
                                    <i class="fa fa-refresh"></i> Reset
                                </button>
                            </div>
                        </div>

                        <!-- Campaigns Table -->
                        <div class="table-responsive">
                            <table class="table table-hover" id="campaigns-table">
                                <thead>
                                    <tr>
                                        <th>S.No.</th>
                                        <th>Campaign Name</th>
                                        <th>Campaign ID</th>
                                        <th>Product</th>
                                        <th>Team</th>
                                        <th>Status</th>
                                        <th>Budget</th>
                                        <th>Duration</th>
                                        <th>Leads</th>
                                        <th>Conversions</th>
                                        <th>Conv. Rate</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="campaigns-tbody">
                                    <tr>
                                        <td colspan="12" class="text-center py-4">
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
    </div>

    <style>
        /* Fix modal z-index layering with high specificity */
        body .modal-backdrop.show {
            z-index: 1040 !important;
        }

        body #campaignStatsModal.modal.show {
            z-index: 1055 !important;
            display: block !important;
        }

        body #campaignStatsModal.modal .modal-dialog {
            z-index: 1055 !important;
            position: relative !important;
            transform: translate(0, 0) !important;
        }

        body #campaignStatsModal.modal .modal-content {
            z-index: 1055 !important;
            position: relative !important;
        }

        /* Ensure notify alerts are properly styled */
        .notify-alert {
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
    </style>

    <!-- Create/Edit Campaign Modal -->
    <div class="modal fade" id="campaignModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="campaignModalLabel">Create Campaign</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="campaign-form">
                    <div class="modal-body">
                        <input type="hidden" id="campaign-id">

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Campaign Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="campaign-name" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Associated Product</label>
                                <select class="form-select" id="campaign-product-id">
                                    <option value="">Select Product</option>
                                    @foreach($products as $product)
                                        <option value="{{ $product->id }}">{{ $product->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Marketing Team</label>
                                <select class="form-select" id="campaign-team-id">
                                    <option value="">Select Team (Optional)</option>
                                    @foreach($teams as $team)
                                        <option value="{{ $team->id }}">{{ $team->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Platform <span class="text-danger">*</span></label>
                                <select class="form-select" id="campaign-platform" required>
                                    <option value="manual">Manual</option>
                                    <option value="facebook">Facebook</option>
                                    <option value="instagram">Instagram</option>
                                    <option value="google">Google</option>
                                    <option value="whatsapp">WhatsApp</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Campaign ID <small class="text-muted">(from Ads
                                        Manager)</small></label>
                                <input type="text" class="form-control" id="campaign-external-id"
                                    placeholder="e.g., 120218367853410483">
                            </div>
                        </div>

                        {{-- Meta (Facebook/Instagram) specific fields --}}
                        <div id="meta-fields-section" style="display:none;">
                            <div class="alert alert-info py-2 px-3 mb-3">
                                <i class="fa fa-facebook-square me-1"></i>
                                <strong>Meta Lead Ads Settings</strong> &mdash; These link your Facebook/Instagram Lead Form to
                                this campaign.
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Facebook Page ID <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="campaign-facebook-page-id"
                                        placeholder="e.g., 234834383050523">
                                    <small class="text-muted">Found in your Facebook Page &rarr; About &rarr; Page Transparency</small>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Facebook Form ID <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="campaign-facebook-form-id"
                                        placeholder="e.g., 1536426094274943">
                                    <small class="text-muted">Found in Ads Manager &rarr; Your Ad &rarr; Lead Form &rarr; Form ID. Also visible in the webhook log.</small>
                                </div>
                            </div>
                        </div>

                        {{-- Google Forms specific fields --}}
                        <div id="google-fields-section" style="display:none;">
                            <div class="alert alert-success py-2 px-3 mb-3">
                                <i class="fa fa-google me-1"></i>
                                <strong>Google Forms Settings</strong> &mdash; Set a unique ID here, then paste it into your Google Apps Script as <code>CAMPAIGN_FORM_ID</code>.
                            </div>
                            <div class="row">
                                <div class="col-md-12 mb-3">
                                    <label class="form-label">Google Form ID <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="campaign-google-form-id"
                                        placeholder="e.g., logistics-leads-2026">
                                    <small class="text-muted">
                                        Choose any unique slug (e.g. <code>logistics-leads-2026</code>).
                                        You will paste this exact value into your Google Apps Script.
                                    </small>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Status <span class="text-danger">*</span></label>
                                <select class="form-select" id="campaign-status" required>
                                    <option value="active">Active</option>
                                    <option value="paused">Paused</option>
                                    <option value="completed">Completed</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Budget</label>
                                <input type="number" class="form-control" id="campaign-budget" min="0" step="0.01"
                                    placeholder="0.00">
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Start Date</label>
                                <input type="date" class="form-control" id="campaign-start-date">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">End Date</label>
                                <input type="date" class="form-control" id="campaign-end-date">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Campaign</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Campaign Statistics Modal -->
        <div class="modal fade" id="campaignStatsModal" tabindex="-1">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header bg-primary text-white">
                        <h5 class="modal-title" id="campaignStatsModalLabel">
                            <i class="fa fa-chart-bar"></i> Campaign Statistics
                        </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <div class="card bg-light">
                                    <div class="card-body text-center">
                                        <i class="fa fa-users fa-2x text-primary mb-2"></i>
                                        <h3 class="mb-0" id="stats-total-leads">0</h3>
                                        <p class="text-muted mb-0">Total Leads</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <div class="card bg-light">
                                    <div class="card-body text-center">
                                        <i class="fa fa-check-circle fa-2x text-success mb-2"></i>
                                        <h3 class="mb-0" id="stats-conversions">0</h3>
                                        <p class="text-muted mb-0">Conversions</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4 mb-3">
                                <div class="card bg-light">
                                    <div class="card-body text-center">
                                        <i class="fa fa-percentage fa-2x text-info mb-2"></i>
                                        <h3 class="mb-0" id="stats-conversion-rate">0%</h3>
                                        <p class="text-muted mb-0">Conversion Rate</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4 mb-3">
                                <div class="card bg-light">
                                    <div class="card-body text-center">
                                        <i class="fa fa-rupee-sign fa-2x text-warning mb-2"></i>
                                        <h3 class="mb-0" id="stats-cost-per-lead">₹0</h3>
                                        <p class="text-muted mb-0">Cost Per Lead</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4 mb-3">
                                <div class="card bg-light">
                                    <div class="card-body text-center">
                                        <i class="fa fa-chart-line fa-2x text-danger mb-2"></i>
                                        <h3 class="mb-0" id="stats-roi">0%</h3>
                                        <p class="text-muted mb-0">ROI</p>
                                    </div>
                                </div>
                            </div>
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
                // Helper function for Cuba theme notifications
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
                        z_index: 9999,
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
                    // Move modal to body to fix z-index issues
                    $('#campaignStatsModal').appendTo('body');

                    // Check if we should auto-open the create modal
                    const urlParams = new URLSearchParams(window.location.search);
                    if (urlParams.get('openModal') === 'create') {
                        // Trigger the create button after a short delay
                        setTimeout(function () {
                            $('#create-campaign-btn').click();
                        }, 500);
                        // Clean up URL
                        window.history.replaceState({}, document.title, window.location.pathname);
                    }

                    loadCampaigns();

                    $('#filter-status').on('change', function () {
                        currentPage = 1;
                        loadCampaigns();
                    });

                    $('#filter-search').on('keyup', debounce(function () {
                        currentPage = 1;
                        loadCampaigns();
                    }, 500));

                    $('#reset-filters').on('click', function () {
                        $('#filter-status, #filter-search').val('');
                        currentPage = 1;
                        loadCampaigns();
                    });

                    $('#create-campaign-btn, .create-campaign-btn').on('click', function () {
                        openCreateModal();
                    });

                    // Show/hide Meta fields when platform changes
                    $('#campaign-platform').on('change', function () {
                        toggleMetaFields($(this).val());
                    });

                    $('#campaign-form').on('submit', function (e) {
                        e.preventDefault();
                        saveCampaign();
                    });
                });

                function loadCampaigns() {
                    $.ajax({
                        url: '{{ route("admin.campaigns.index") }}',
                        method: 'GET',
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
                            showNotify('Error loading campaigns', 'danger');
                        }
                    });
                }

                function renderTable(campaigns, pagination) {
                    let html = '';
                    if (campaigns.length === 0) {
                        html = '<tr><td colspan="12" class="text-center py-4">No campaigns found</td></tr>';
                    } else {
                        campaigns.forEach(function (campaign, index) {
                            const statusBadge = campaign.status === 'active' ? 'badge-success' :
                                campaign.status === 'paused' ? 'badge-warning' : 'badge-secondary';

                            const serialNumber = (pagination.current_page - 1) * pagination.per_page + index + 1;

                            html += `<tr>
                                                                            <td>${serialNumber}</td>
                                                                            <td><strong>${campaign.name}</strong></td>
                                                                            <td>${campaign.campaign_id || 'N/A'}</td>
                                                                            <td>${campaign.product_name}</td>
                                                                            <td>${campaign.team_name !== 'N/A' ? `<span class="badge badge-light-info">${campaign.team_name}</span>` : '<span class="text-muted">—</span>'}</td>
                                                                            <td><span class="badge ${statusBadge}">${campaign.status.toUpperCase()}</span></td>
                                                                            <td>₹${campaign.budget}</td>
                                                                            <td><small>${campaign.start_date || 'N/A'} to ${campaign.end_date || 'N/A'}</small></td>
                                                                            <td>${campaign.total_leads}</td>
                                                                            <td>${campaign.total_conversions}</td>
                                                                            <td>${campaign.conversion_rate}%</td>
                                                                            <td>
                                                                                <div class="btn-group btn-group-sm">
                                                                                    <button class="btn btn-info btn-sm" onclick="viewStats(${campaign.id})" title="View Stats">
                                                                                        <i class="fa fa-chart-bar"></i>
                                                                                    </button>
                                                                                    <button class="tc-action btn btn-warning btn-sm" onclick="editCampaign(${campaign.id})" title="Edit" aria-label="Edit" data-action="edit"><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i></button>
                                                                                    <button class="tc-action btn btn-danger btn-sm" onclick="deleteCampaign(${campaign.id})" title="Delete" aria-label="Delete" data-action="delete"><i class="fa-solid fa-trash-can" aria-hidden="true"></i></button>
                                                                                </div>
                                                                            </td>
                                                                        </tr>`;
                        });
                    }
                    $('#campaigns-tbody').html(html);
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
                    loadCampaigns();
                }

                function openCreateModal() {
                    $('#campaign-form')[0].reset();
                    $('#campaign-id').val('');
                    $('#campaign-platform').val('manual');
                    $('#campaign-team-id').val('');
                    $('#meta-fields-section').hide();
                    $('#google-fields-section').hide();
                    $('#campaignModalLabel').text('Create Campaign');
                    var campaignModal = new bootstrap.Modal(document.getElementById('campaignModal'));
                    campaignModal.show();
                }

                function toggleMetaFields(platform) {
                    if (platform === 'facebook' || platform === 'instagram') {
                        $('#meta-fields-section').slideDown(200);
                        $('#google-fields-section').slideUp(200);
                        $('#campaign-google-form-id').val('');
                    } else if (platform === 'google') {
                        $('#google-fields-section').slideDown(200);
                        $('#meta-fields-section').slideUp(200);
                        $('#campaign-facebook-page-id').val('');
                        $('#campaign-facebook-form-id').val('');
                    } else {
                        $('#meta-fields-section').slideUp(200);
                        $('#google-fields-section').slideUp(200);
                        $('#campaign-facebook-page-id').val('');
                        $('#campaign-facebook-form-id').val('');
                        $('#campaign-google-form-id').val('');
                    }
                }

                function editCampaign(id) {
                    $.ajax({
                        url: `{{ route('admin.campaigns.index') }}/${id}`,
                        method: 'GET',
                        success: function (response) {
                            if (response.success) {
                                const campaign = response.data;
                                $('#campaign-id').val(campaign.id);
                                $('#campaign-name').val(campaign.name);
                                $('#campaign-external-id').val(campaign.campaign_id);
                                $('#campaign-platform').val(campaign.platform || 'manual');
                                $('#campaign-facebook-page-id').val(campaign.facebook_page_id);
                                $('#campaign-facebook-form-id').val(campaign.facebook_form_id);
                                $('#campaign-google-form-id').val(campaign.google_form_id);
                                $('#campaign-status').val(campaign.status);
                                $('#campaign-budget').val(campaign.budget);
                                $('#campaign-start-date').val(campaign.start_date);
                                $('#campaign-end-date').val(campaign.end_date);
                                $('#campaign-product-id').val(campaign.product_id);
                                $('#campaign-team-id').val(campaign.team_id || '');
                                // Show/hide platform-specific fields
                                toggleMetaFields($('#campaign-platform').val());
                                $('#campaignModalLabel').text('Edit Campaign');
                                var campaignModal = new bootstrap.Modal(document.getElementById('campaignModal'));
                                campaignModal.show();
                            }
                        },
                        error: function () {
                            showNotify('Error loading campaign details', 'danger');
                        }
                    });
                }

                function deleteCampaign(id) {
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
                                url: `{{ route('admin.campaigns.index') }}/${id}`,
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
                                        loadCampaigns();
                                    } else {
                                        showNotify(response.message, 'danger');
                                    }
                                },
                                error: function (xhr) {
                                    showNotify(xhr.responseJSON?.message || 'Error deleting campaign', 'danger');
                                }
                            });
                        }
                    });
                }

                function viewStats(id) {
                    $.ajax({
                        url: `{{ route('admin.campaigns.index') }}/${id}/stats`,
                        method: 'GET',
                        success: function (response) {
                            if (response.success) {
                                const stats = response.data;
                                console.log('Stats received:', stats);

                                // Populate modal with stats
                                $('#stats-total-leads').text(stats.total_leads);
                                $('#stats-conversions').text(stats.total_conversions);
                                $('#stats-conversion-rate').text(stats.conversion_rate + '%');
                                $('#stats-cost-per-lead').text('₹' + (stats.cost_per_lead || '0'));
                                $('#stats-roi').text(stats.roi + '%');

                                console.log('Modal populated, attempting to show...');

                                // Try to show modal
                                try {
                                    var modalElement = document.getElementById('campaignStatsModal');
                                    console.log('Modal element:', modalElement);

                                    var statsModal = new bootstrap.Modal(modalElement, {
                                        backdrop: true,
                                        keyboard: true,
                                        focus: true
                                    });
                                    console.log('Modal instance created:', statsModal);

                                    statsModal.show();
                                    console.log('Modal show() called');
                                } catch (error) {
                                    console.error('Error showing modal:', error);
                                    // Fallback to jQuery
                                    $('#campaignStatsModal').modal('show');
                                }
                            }
                        },
                        error: function () {
                            showNotify('Error loading campaign statistics', 'danger');
                        }
                    });
                }

                function saveCampaign() {
                    const campaignId = $('#campaign-id').val();
                    const isEdit = campaignId !== '';

                    const formData = {
                        name: $('#campaign-name').val(),
                        campaign_id: $('#campaign-external-id').val(),
                        platform: $('#campaign-platform').val() || 'manual',
                        facebook_page_id: $('#campaign-facebook-page-id').val() || null,
                        facebook_form_id: $('#campaign-facebook-form-id').val() || null,
                        google_form_id: $('#campaign-google-form-id').val() || null,
                        status: $('#campaign-status').val(),
                        budget: $('#campaign-budget').val() || null,
                        start_date: $('#campaign-start-date').val() || null,
                        end_date: $('#campaign-end-date').val() || null,
                        product_id: $('#campaign-product-id').val() || null,
                        team_id: $('#campaign-team-id').val() || null,
                    };

                    const url = isEdit ? `{{ route('admin.campaigns.index') }}/${campaignId}` : '{{ route("admin.campaigns.store") }}';
                    const method = isEdit ? 'PUT' : 'POST';

                    $.ajax({
                        url: url,
                        method: method,
                        data: formData,
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                        },
                        success: function (response) {
                            if (response.success) {
                                showNotify(response.message, 'success');
                                $('#campaignModal').modal('hide');
                                loadCampaigns();
                            }
                        },
                        error: function (xhr) {
                            const errors = xhr.responseJSON?.errors;
                            if (errors) {
                                let errorMsg = Object.values(errors).flat().join(', ');
                                showNotify(errorMsg, 'danger');
                            } else {
                                showNotify('Error saving campaign', 'danger');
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