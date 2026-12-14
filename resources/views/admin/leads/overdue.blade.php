@extends('layouts.master')

@section('main_content')
    <div id="leads-header">
        <div class="container-fluid">
            <div class="page-title">
                <div class="row">
                    <div class="col-6">
                        <h3>Overdue Leads</h3>
                    </div>
                    <div class="col-6">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}"><i data-feather="home"></i></a>
                            </li>
                            <li class="breadcrumb-item"><a href="{{ route('admin.leads.index') }}">Leads</a></li>
                            <li class="breadcrumb-item active">Overdue</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Container-fluid starts-->
    <div id="leads-list-view">
        <div class="container-fluid">
            <div class="row">
                <div class="col-sm-12">
                    <div class="card">
                        <div class="card-header pb-0">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h5>Overdue Leads (Not Contacted Within SLA)</h5>
                            </div>
                            <!-- Filters Section -->
                            <div class="row mb-3">
                                <div class="col-md-3">
                                    <label class="form-label fw-bold small">SLA Hours</label>
                                    <select class="form-select form-select-sm filter-input" id="sla-hours">
                                        <option value="24">24 Hours</option>
                                        <option value="48" selected>48 Hours</option>
                                        <option value="72">72 Hours</option>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label fw-bold small">Sales User</label>
                                    <select class="form-select form-select-sm filter-input" id="filter-user-id">
                                        <option value="">All Users</option>
                                        @foreach($users as $user)
                                            <option value="{{ $user->id }}">{{ $user->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label fw-bold small">Overdue Duration</label>
                                    <select class="form-select form-select-sm filter-input" id="filter-duration">
                                        <option value="">Any Time</option>
                                        <option value="1">1+ Day</option>
                                        <option value="2">2+ Days</option>
                                        <option value="3">3+ Days</option>
                                        <option value="7">7+ Days</option>
                                        <option value="15">15+ Days</option>
                                        <option value="30">30+ Days</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="card-body pt-0">
                            <!-- Overdue Leads Table -->
                            <div class="table-responsive">
                                <table class="table table-hover" id="overdue-leads-table">
                                    <thead>
                                        <tr>
                                            <th>S.No.</th>
                                            <th>Name</th>
                                            <th>Phone</th>
                                            <th>Email</th>
                                            <th>Source</th>
                                            <th>Campaign</th>
                                            <th>Stage</th>
                                            <th>Priority</th>
                                            <th>Assigned To</th>
                                            <th>Days Old</th>
                                            <th>Created</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody id="overdue-leads-tbody">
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
                                <div id="overdue-pagination-info"></div>
                                <nav>
                                    <ul class="pagination pagination-sm" id="overdue-pagination-links"></ul>
                                </nav>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Container-fluid Ends-->

    <!-- Lead Detail View (Hidden by default) -->
    <div id="leads-detail-view" style="display: none; min-height: 400px;">
        <div class="row">
            <div class="col-sm-12 text-center py-5" id="lead-detail-loader">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
                <p class="mt-2">Loading lead details...</p>
            </div>
            <div id="lead-detail-content-area" class="col-sm-12"></div>
        </div>
    </div>

    <!-- Edit Lead Modal -->
    <div class="modal fade" id="leadModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content" id="lead-modal-content">
                <!-- Content will be loaded via AJAX -->
            </div>
        </div>
    </div>

    <!-- Reassign Lead Modal -->
    <div class="modal fade" id="reassignModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Reassign Lead</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="reassign-form">
                    <div class="modal-body">
                        <input type="hidden" id="reassign-lead-id">
                        <div class="mb-3">
                            <label class="form-label">Assign To</label>
                            <select class="form-select" id="reassign-to-user" required>
                                <!-- Will be populated via AJAX -->
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Reason (Optional)</label>
                            <textarea class="form-control" id="reassign-reason" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Reassign</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @push('scripts')
        <script src="{{ asset('assets/js/lead-management.js') }}"></script>
        <script>
            window.LeadPermissions = {
                canCreate: {{ auth()->user()->can('leads.create') ? 'true' : 'false' }},
                canEdit:   {{ auth()->user()->can('leads.edit')   ? 'true' : 'false' }},
                canDelete: {{ auth()->user()->can('leads.delete') ? 'true' : 'false' }},
            };
        </script>
        <script>
            (function () {
                'use strict';

                let currentPage = 1;

                function initializeOverdueLeads() {
                    console.log('=== INITIALIZING OVERDUE LEADS PAGE ===');

                    if (typeof jQuery === 'undefined') {
                        console.error('jQuery not loaded!');
                        setTimeout(initializeOverdueLeads, 100);
                        return;
                    }

                    console.log('jQuery loaded, loading overdue leads...');
                    loadOverdueLeads();

                    // Load users for reassignment dropdown
                    if (typeof loadUsers === 'function') {
                        loadUsers();
                    }

                    jQuery('.filter-input').on('change', function () {
                        currentPage = 1;
                        loadOverdueLeads();
                    });
                }

                function loadOverdueLeads() {
                    const slaHours = jQuery('#sla-hours').val() || 48;
                    const userId = jQuery('#filter-user-id').val();
                    const overdueDuration = jQuery('#filter-duration').val();
                    
                    console.log('=== LOADING OVERDUE LEADS ===');
                    console.log('SLA Hours:', slaHours, 'User:', userId, 'Duration:', overdueDuration, 'Page:', currentPage);

                    jQuery.ajax({
                        url: '{{ route("admin.leads.overdue") }}',
                        type: 'GET',
                        data: {
                            sla_hours: slaHours,
                            user_id: userId,
                            overdue_duration: overdueDuration,
                            page: currentPage
                        },
                        dataType: 'json',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json'
                        },
                        success: function (response) {
                            console.log('=== SUCCESS ===', response);

                            if (response && response.success && response.data) {
                                if (response.permissions) {
                                    window.LeadPermissions = {
                                        canCreate: response.permissions.can_create,
                                        canEdit: response.permissions.can_edit,
                                        canDelete: response.permissions.can_delete
                                    };
                                }
                                console.log('Rendering', response.data.length, 'overdue leads');
                                renderOverdueLeadsTable(response.data, response.pagination);
                                renderPagination(response.pagination);
                            } else {
                                console.error('Invalid response format');
                                jQuery('#overdue-leads-tbody').html('<tr><td colspan="12" class="text-center text-danger">Invalid response format</td></tr>');
                            }
                        },
                        error: function (xhr, status, error) {
                            console.error('=== ERROR ===', status, error);
                            jQuery('#overdue-leads-tbody').html('<tr><td colspan="12" class="text-center text-danger">Error: ' + status + '</td></tr>');
                        }
                    });
                }

                function renderOverdueLeadsTable(leads, pagination) {
                    let html = '';
                    if (!leads || leads.length === 0) {
                        html = '<tr><td colspan="12" class="text-center py-4">No overdue leads found</td></tr>';
                    } else {
                        leads.forEach(function (lead, index) {
                            const serialNumber = (pagination.current_page - 1) * pagination.per_page + index + 1;
                            html += `<tr class="table-warning">
                                    <td>${serialNumber}</td>
                                    <td>${lead.full_name}</td>
                                    <td>${lead.phone}</td>
                                    <td>${lead.email || 'N/A'}</td>
                                    <td><span class="badge badge-light-primary">${lead.source_platform}</span></td>
                                    <td>${lead.campaign_name}</td>
                                    <td>
                                        <span class="badge badge-${getStageColor(lead.lead_stage)}">${lead.lead_stage}</span>
                                        ${lead.sub_status ? `<div class="mt-1"><span class="badge badge-light-dark" style="font-size: 10.5px;"><i class="fa fa-angle-right me-1 text-muted"></i>${lead.sub_status}</span></div>` : ''}
                                    </td>
                                    <td><span class="badge badge-${getPriorityColor(lead.priority)}">${lead.priority}</span></td>
                                    <td>${lead.assigned_to}</td>
                                    <td><span class="badge badge-danger">${lead.days_old} days</span></td>
                                    <td><small>${lead.created_at}</small></td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <button class="tc-action btn btn-info btn-sm" onclick="viewLead(${lead.id})" title="View" aria-label="View" data-action="view"><i class="fa-solid fa-eye" aria-hidden="true"></i></button>
                                            ${(window.LeadPermissions && window.LeadPermissions.canEdit) ? `<button class="tc-action btn btn-warning btn-sm" onclick="editLead(${lead.id})" title="Edit" aria-label="Edit" data-action="edit"><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i></button>` : ''}
                                            ${(window.LeadPermissions && window.LeadPermissions.canDelete) ? `<button type="button" class="tc-action" onclick="deleteLead(${lead.id})" title="Delete lead" aria-label="Delete lead" data-action="delete"><i class="fa-solid fa-trash-can" aria-hidden="true"></i></button>` : ''}
                                            <button class="btn btn-secondary btn-sm" onclick="reassignLead(${lead.id})" title="Reassign">
                                                <i class="fa fa-exchange"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>`;
                        });
                    }

                    jQuery('#overdue-leads-tbody').html(html);
                }

                function renderPagination(pagination) {
                    if (!pagination) return;

                    jQuery('#overdue-pagination-info').html(`Showing ${pagination.current_page} of ${pagination.last_page} pages (${pagination.total} total)`);

                    let html = '';
                    if (pagination.current_page > 1) {
                        html += `<li class="page-item"><a class="page-link" href="#" onclick="changeOverduePage(${pagination.current_page - 1}); return false;">Previous</a></li>`;
                    }

                    for (let i = 1; i <= pagination.last_page; i++) {
                        if (i === pagination.current_page) {
                            html += `<li class="page-item active"><span class="page-link">${i}</span></li>`;
                        } else if (i === 1 || i === pagination.last_page || (i >= pagination.current_page - 2 && i <= pagination.current_page + 2)) {
                            html += `<li class="page-item"><a class="page-link" href="#" onclick="changeOverduePage(${i}); return false;">${i}</a></li>`;
                        } else if (i === pagination.current_page - 3 || i === pagination.current_page + 3) {
                            html += `<li class="page-item disabled"><span class="page-link">...</span></li>`;
                        }
                    }

                    if (pagination.current_page < pagination.last_page) {
                        html += `<li class="page-item"><a class="page-link" href="#" onclick="changeOverduePage(${pagination.current_page + 1}); return false;">Next</a></li>`;
                    }

                    jQuery('#overdue-pagination-links').html(html);
                }

                window.changeOverduePage = function (page) {
                    currentPage = page;
                    loadOverdueLeads();
                };

                // Alias for lead-management.js compatibility
                window.loadLeadsNow = function () {
                    loadOverdueLeads();
                };

                function getStageColor(stage) {
                    if (!stage) return 'secondary';
                    const s = stage.toLowerCase();
                    const colors = {
                        'new': 'info',
                        'contacted': 'primary',
                        'qualified': 'warning',
                        'converted': 'success',
                        'lost': 'danger'
                    };
                    return colors[s] || 'secondary';
                }

                function getPriorityColor(priority) {
                    const colors = {
                        'low': 'success',
                        'medium': 'warning',
                        'high': 'danger'
                    };
                    return colors[priority] || 'secondary';
                }

                // Initialize
                if (document.readyState === 'loading') {
                    document.addEventListener('DOMContentLoaded', function () {
                        setTimeout(initializeOverdueLeads, 100);
                    });
                } else {
                    setTimeout(initializeOverdueLeads, 100);
                }

                window.addEventListener('load', function () {
                    setTimeout(initializeOverdueLeads, 200);
                });

                // Toast notification function
                function showToast(message, type = 'success') {
                    $.notify({
                        title: type === 'success' ? 'Success' : type === 'error' ? 'Error' : 'Info',
                        message: message
                    }, {
                        type: type === 'error' ? 'danger' : type,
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
            })();
        </script>
    @endpush
@endsection