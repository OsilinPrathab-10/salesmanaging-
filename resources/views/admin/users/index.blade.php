@extends('layouts.master')

@section('main_content')
    <div class="container-fluid">
        <div class="page-title">
            <div class="row">
                <div class="col-6">
                    <h3>User Management</h3>
                </div>
                <div class="col-6">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}"><i data-feather="home"></i></a>
                        </li>
                        <li class="breadcrumb-item active">User Management</li>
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
                            <h5>Team Members</h5>
                            <button class="btn btn-primary btn-sm" id="create-user-btn">
                                <i class="fa fa-plus"></i> Add New User
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <!-- Filters -->
                        <div class="row mb-3">
                            <div class="col-md-3">
                                <select class="form-select form-select-sm" id="filter-role">
                                    <option value="">All Roles</option>
                                    <option value="Admin">Admin</option>
                                    <option value="Manager">Manager</option>
                                    <option value="Team Lead">Team Lead</option>
                                    <option value="Sales Executive">Sales Executive</option>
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
                                    placeholder="Search by name, email, phone...">
                            </div>
                            <div class="col-md-2">
                                <button class="btn btn-sm btn-secondary" id="reset-filters">
                                    <i class="fa fa-refresh"></i> Reset
                                </button>
                            </div>
                        </div>

                        <!-- Users Table -->
                        <div class="table-responsive">
                            <table class="table table-hover" id="users-table">
                                <thead>
                                    <tr>
                                        <th>S.No.</th>
                                        <th>Name</th>
                                        <th>Email</th>
                                        <th>Phone</th>
                                        <th>Role</th>
                                        <th>Languages</th>
                                        <th>Status</th>
                                        <th>Assigned Leads</th>
                                        <th>Conversions</th>
                                        <th>Joined</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="users-tbody">
                                    <tr>
                                        <td colspan="10" class="text-center py-4">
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

    <!-- Create/Edit User Modal -->
    <div class="modal fade" id="userModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content" id="user-modal-content">
                <!-- Content will be loaded via AJAX -->
            </div>
        </div>
    </div>

    @push('scripts')
        <script src="{{ asset('assets/js/user-management.js') }}"></script>
        <script>
            let currentPage = 1;
            let currentFilters = {};

            $(document).ready(function () {
                // Check if we should auto-open the create modal
                const urlParams = new URLSearchParams(window.location.search);
                if (urlParams.get('openModal') === 'create') {
                    // Trigger the create button after a short delay
                    setTimeout(function () {
                        $('#create-user-btn').click();
                    }, 500);
                    // Clean up URL
                    window.history.replaceState({}, document.title, window.location.pathname);
                }

                loadUsers();

                // Filter changes
                $('#filter-role, #filter-status').on('change', function () {
                    currentPage = 1;
                    loadUsers();
                });

                $('#filter-search').on('keyup', debounce(function () {
                    currentPage = 1;
                    loadUsers();
                }, 500));

                // Reset filters
                $('#reset-filters').on('click', function () {
                    $('#filter-role, #filter-status, #filter-search').val('');
                    currentPage = 1;
                    loadUsers();
                });

                // Create user button - Unbind first to prevent multiple firings
                $('#create-user-btn, .create-user-btn').off('click').on('click', function (e) {
                    e.preventDefault(); // Prevent default link behavior
                    openCreateUserModal();
                });
            });



            function loadUsers() {
                currentFilters = {
                    role: $('#filter-role').val(),
                    status: $('#filter-status').val(),
                    search: $('#filter-search').val(),
                    page: currentPage
                };

                $.ajax({
                    url: '{{ route("admin.users.index") }}',
                    method: 'GET',
                    data: currentFilters,
                    success: function (response) {
                        if (response.success) {
                            renderUsersTable(response.data, response.pagination);
                            renderPagination(response.pagination);
                        }
                    },
                    error: function () {
                        showToast('Error loading users', 'error');
                    }
                });
            }

            function renderUsersTable(users, pagination) {
                let html = '';
                if (users.length === 0) {
                    html = '<tr><td colspan="10" class="text-center py-4">No users found</td></tr>';
                } else {
                    users.forEach(function (user, index) {
                        const serialNumber = ((currentPage - 1) * pagination.per_page) + index + 1;
                        let statusBadge = user.is_active
                            ? '<span class="badge badge-success">Active</span>'
                            : '<span class="badge badge-danger">Inactive</span>';

                        html += `<tr>
                                                            <td>${serialNumber}</td>
                                                            <td>${user.name}</td>
                                                            <td>${user.email}</td>
                                                            <td>${user.phone}</td>
                                                            <td><span class="badge badge-light-primary">${user.roles}</span></td>
                                                            <td><small>${user.languages}</small></td>
                                                            <td>${statusBadge}</td>
                                                            <td>${user.assigned_leads_count}</td>
                                                            <td>${user.conversions_count}</td>
                                                            <td><small>${user.created_at}</small></td>
                                                            <td>
                                                                <div class="btn-group btn-group-sm">
                                                                    <button class="tc-action btn btn-info btn-sm" onclick="viewUser(${user.id})" title="View Details" aria-label="View Details" data-action="view"><i class="fa-solid fa-eye" aria-hidden="true"></i></button>
                                                                    <button class="tc-action btn btn-warning btn-sm" onclick="editUser(${user.id})" title="Edit" aria-label="Edit" data-action="edit"><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i></button>
                                                                    <button class="btn btn-${user.is_active ? 'secondary' : 'success'} btn-sm" 
                                                                            onclick="toggleUserStatus(${user.id})" title="Toggle Status">
                                                                        <i class="fa fa-${user.is_active ? 'ban' : 'check'}"></i>
                                                                    </button>
                                                                    <button class="tc-action btn btn-danger btn-sm" onclick="deleteUser(${user.id})" title="Delete" aria-label="Delete" data-action="delete"><i class="fa-solid fa-trash-can" aria-hidden="true"></i></button>
                                                                </div>
                                                            </td>
                                                        </tr>`;
                    });
                }
                $('#users-tbody').html(html);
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
                loadUsers();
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