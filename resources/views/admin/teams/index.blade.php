@extends('layouts.master')

@section('main_content')
    <div class="container-fluid">
        <div class="page-title">
            <div class="row">
                <div class="col-6">
                    <h3>Sales Teams</h3>
                </div>
                <div class="col-6">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}"><i data-feather="home"></i></a>
                        </li>
                        <li class="breadcrumb-item">Sales Team</li>
                        <li class="breadcrumb-item active">Teams</li>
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
                            <h5>Sales Teams</h5>
                            <button class="btn btn-primary btn-sm" id="create-team-btn">
                                <i class="fa fa-plus"></i> Add New Team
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
                            <div class="col-md-3">
                                <select class="form-select form-select-sm" id="filter-team-lead">
                                    <option value="">All Team Leads</option>
                                    @foreach(\App\Models\User::role(['Manager', 'Team Lead'])->where('is_active', true)->get() as $user)
                                        <option value="{{ $user->id }}">{{ $user->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <input type="text" class="form-control form-control-sm" id="filter-search"
                                    placeholder="Search by name...">
                            </div>
                            <div class="col-md-2">
                                <button class="btn btn-sm btn-secondary" id="reset-filters">
                                    <i class="fa fa-refresh"></i> Reset
                                </button>
                            </div>
                        </div>

                        <!-- Teams Table -->
                        <div class="table-responsive">
                            <table class="table table-hover" id="teams-table">
                                <thead>
                                    <tr>
                                        <th>S.No.</th>
                                        <th>Team Name</th>
                                        <th>Team Lead</th>
                                        <th>Members</th>
                                        <th>Active Members</th>
                                        <th>Status</th>
                                        <th>Created</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="teams-tbody">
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
    <!-- Container-fluid Ends-->

    <!-- Create/Edit Team Modal -->
    <div class="modal fade" id="teamModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content" id="team-modal-content">
                <!-- Content will be loaded via AJAX -->
            </div>
        </div>
    </div>

    <!-- Add Member Modal -->
    <div class="modal fade" id="addMemberModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add Team Member</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="add-member-form">
                    <div class="modal-body">
                        <input type="hidden" id="add-member-team-id">
                        <div class="mb-3">
                            <label class="form-label">Select User</label>
                            <select class="form-select" id="add-member-user-id" required>
                                <option value="">Choose user...</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Role</label>
                            <select class="form-select" id="add-member-role" required>
                                <option value="member">Member</option>
                                <option value="lead">Lead</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Add Member</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @push('scripts')
        <link rel="stylesheet" type="text/css" href="{{ asset('assets/css/vendors/select2.css') }}">
        <script src="{{ asset('assets/js/select2/select2.full.min.js') }}"></script>
        <script src="{{ asset('assets/js/team-management.js') }}"></script>
        <script>
            let currentPage = 1;
            let currentFilters = {};
            let currentTeamId = null;

            $(document).ready(function () {
                // Initialize Select2 for Add Member Modal
                $('#add-member-user-id').select2({
                    dropdownParent: $('#addMemberModal'),
                    placeholder: "Choose user...",
                    allowClear: true,
                    width: '100%'
                });

                loadTeams();

                // Filter changes
                $('#filter-status, #filter-team-lead').on('change', function () {
                    currentPage = 1;
                    loadTeams();
                });

                $('#filter-search').on('keyup', debounce(function () {
                    currentPage = 1;
                    loadTeams();
                }, 500));

                // Reset filters
                $('#reset-filters').on('click', function () {
                    $('#filter-status, #filter-team-lead, #filter-search').val('');
                    currentPage = 1;
                    loadTeams();
                });

                // Create team button
                $('#create-team-btn').on('click', function () {
                    openCreateTeamModal();
                });
            });

            function loadTeams() {
                currentFilters = {
                    status: $('#filter-status').val(),
                    team_lead: $('#filter-team-lead').val(),
                    search: $('#filter-search').val(),
                    page: currentPage
                };

                $.ajax({
                    url: '{{ route("admin.teams.index") }}',
                    method: 'GET',
                    data: currentFilters,
                    success: function (response) {
                        if (response.success) {
                            renderTeamsTable(response.data, response.pagination);
                            renderPagination(response.pagination);
                        }
                    },
                    error: function () {
                        showToast('Error loading teams', 'error');
                    }
                });
            }

            function renderTeamsTable(teams, pagination) {
                let html = '';
                if (teams.length === 0) {
                    html = '<tr><td colspan="8" class="text-center py-4">No teams found</td></tr>';
                } else {
                    teams.forEach(function (team, index) {
                        let statusBadge = team.is_active
                            ? '<span class="badge badge-success">Active</span>'
                            : '<span class="badge badge-danger">Inactive</span>';

                        const serialNumber = (pagination.current_page - 1) * pagination.per_page + index + 1;

                        html += `<tr>
                                            <td>${serialNumber}</td>
                                            <td><strong>${team.name}</strong><br><small class="text-muted">${team.description}</small></td>
                                            <td>${team.team_lead}</td>
                                            <td>${team.members_count}</td>
                                            <td>${team.active_members_count}</td>
                                            <td>${statusBadge}</td>
                                            <td><small>${team.created_at}</small></td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <button class="tc-action btn btn-info btn-sm" onclick="viewTeam(${team.id})" title="View Details" aria-label="View Details" data-action="view"><i class="fa-solid fa-eye" aria-hidden="true"></i></button>
                                                    <button class="tc-action btn btn-warning btn-sm" onclick="editTeam(${team.id})" title="Edit" aria-label="Edit" data-action="edit"><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i></button>
                                                    <button class="btn btn-${team.is_active ? 'secondary' : 'success'} btn-sm" 
                                                            onclick="toggleTeamStatus(${team.id})" title="Toggle Status">
                                                        <i class="fa fa-${team.is_active ? 'ban' : 'check'}"></i>
                                                    </button>
                                                    <button class="tc-action btn btn-danger btn-sm" onclick="deleteTeam(${team.id})" title="Delete" aria-label="Delete" data-action="delete"><i class="fa-solid fa-trash-can" aria-hidden="true"></i></button>
                                                </div>
                                            </td>
                                        </tr>`;
                    });
                }
                $('#teams-tbody').html(html);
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
                loadTeams();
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
        </script>
    @endpush
@endsection