@extends('layouts.master')

@section('main_content')
    <div id="leads-header">
        <div class="container-fluid">
            <div class="page-title">
                <div class="row">
                    <div class="col-6">
                        <h3>Unattended Leads</h3>
                    </div>
                    <div class="col-6">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}"><i data-feather="home"></i></a>
                            </li>
                            <li class="breadcrumb-item"><a href="{{ route('admin.leads.index') }}">Leads</a></li>
                            <li class="breadcrumb-item active">Unattended</li>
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
                            <div class="d-flex justify-content-between align-items-center">
                                <h5>Unattended Leads (Not Assigned to Any User)</h5>
                            </div>
                        </div>
                        <div class="card-body">
                            <!-- Unattended Leads Table -->
                            <div class="table-responsive">
                                <table class="table table-hover" id="unattended-leads-table">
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
                                    <tbody id="unattended-leads-tbody">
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
                                <div id="unattended-pagination-info"></div>
                                <nav>
                                    <ul class="pagination pagination-sm" id="unattended-pagination-links"></ul>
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
                    <h5 class="modal-title">Assign Lead</h5>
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
                        <button type="submit" class="btn btn-primary">Assign</button>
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

                function initializeUnattendedLeads() {
                    console.log('=== INITIALIZING UNATTENDED LEADS PAGE ===');

                    if (typeof jQuery === 'undefined') {
                        setTimeout(initializeUnattendedLeads, 100);
                        return;
                    }

                    loadUnattendedLeads();

                    // Load users for assignment dropdown
                    if (typeof loadUsers === 'function') {
                        loadUsers();
                    }
                }

                function loadUnattendedLeads() {
                    jQuery.ajax({
                        url: '{{ route("admin.leads.unattended") }}',
                        type: 'GET',
                        data: {
                            page: currentPage
                        },
                        dataType: 'json',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json'
                        },
                        success: function (response) {
                            if (response && response.success && response.data) {
                                if (response.permissions) {
                                    window.LeadPermissions = {
                                        canCreate: response.permissions.can_create,
                                        canEdit: response.permissions.can_edit,
                                        canDelete: response.permissions.can_delete
                                    };
                                }
                                renderUnattendedLeadsTable(response.data, response.pagination);
                                renderPagination(response.pagination);
                            } else {
                                jQuery('#unattended-leads-tbody').html('<tr><td colspan="12" class="text-center text-danger">Invalid response format</td></tr>');
                            }
                        },
                        error: function (xhr, status, error) {
                            jQuery('#unattended-leads-tbody').html('<tr><td colspan="12" class="text-center text-danger">Error: ' + status + '</td></tr>');
                        }
                    });
                }

                function renderUnattendedLeadsTable(leads, pagination) {
                    let html = '';
                    if (!leads || leads.length === 0) {
                        html = '<tr><td colspan="12" class="text-center py-4">No unattended leads found</td></tr>';
                    } else {
                        leads.forEach(function (lead, index) {
                            const serialNumber = (pagination.current_page - 1) * pagination.per_page + index + 1;
                            html += `<tr class="table-light">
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
                                            <td><span class="text-muted">Unassigned</span></td>
                                            <td><span class="badge badge-warning">${lead.days_old} days</span></td>
                                            <td><small>${lead.created_at}</small></td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <button class="tc-action btn btn-info btn-sm" onclick="viewLead(${lead.id})" title="View" aria-label="View" data-action="view"><i class="fa-solid fa-eye" aria-hidden="true"></i></button>
                                                    ${(window.LeadPermissions && window.LeadPermissions.canEdit) ? `<button class="tc-action btn btn-warning btn-sm" onclick="editLead(${lead.id})" title="Edit" aria-label="Edit" data-action="edit"><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i></button>` : ''}
                                                    ${(window.LeadPermissions && window.LeadPermissions.canDelete) ? `<button type="button" class="tc-action" onclick="deleteLead(${lead.id})" title="Delete lead" aria-label="Delete lead" data-action="delete"><i class="fa-solid fa-trash-can" aria-hidden="true"></i></button>` : ''}
                                                    <button class="btn btn-primary btn-sm" onclick="reassignLead(${lead.id})" title="Assign Now">
                                                        <i class="fa fa-user-plus"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>`;
                        });
                    }

                    jQuery('#unattended-leads-tbody').html(html);
                }

                function renderPagination(pagination) {
                    if (!pagination) return;

                    jQuery('#unattended-pagination-info').html(`Showing ${pagination.current_page} of ${pagination.last_page} pages (${pagination.total} total)`);

                    let html = '';
                    if (pagination.current_page > 1) {
                        html += `<li class="page-item"><a class="page-link" href="#" onclick="changeUnattendedPage(${pagination.current_page - 1}); return false;">Previous</a></li>`;
                    }

                    for (let i = 1; i <= pagination.last_page; i++) {
                        if (i === pagination.current_page) {
                            html += `<li class="page-item active"><span class="page-link">${i}</span></li>`;
                        } else if (i === 1 || i === pagination.last_page || (i >= pagination.current_page - 2 && i <= pagination.current_page + 2)) {
                            html += `<li class="page-item"><a class="page-link" href="#" onclick="changeUnattendedPage(${i}); return false;">${i}</a></li>`;
                        } else if (i === pagination.current_page - 3 || i === pagination.current_page + 3) {
                            html += `<li class="page-item disabled"><span class="page-link">...</span></li>`;
                        }
                    }

                    if (pagination.current_page < pagination.last_page) {
                        html += `<li class="page-item"><a class="page-link" href="#" onclick="changeUnattendedPage(${pagination.current_page + 1}); return false;">Next</a></li>`;
                    }

                    jQuery('#unattended-pagination-links').html(html);
                }

                window.changeUnattendedPage = function (page) {
                    currentPage = page;
                    loadUnattendedLeads();
                };

                // Alias for lead-management.js compatibility
                window.loadLeads = function () {
                    loadUnattendedLeads();
                };

                window.loadLeadsNow = function () {
                    loadUnattendedLeads();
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
                        setTimeout(initializeUnattendedLeads, 100);
                    });
                } else {
                    setTimeout(initializeUnattendedLeads, 100);
                }
            })();
        </script>
    @endpush
@endsection