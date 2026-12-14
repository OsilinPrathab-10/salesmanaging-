@extends('layouts.master')

@section('main_content')
<div class="container-fluid">
    <div class="page-title">
        <div class="row">
            <div class="col-6">
                <h3>Roles & Permissions</h3>
            </div>
            <div class="col-6">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}"><i data-feather="home"></i></a></li>
                    <li class="breadcrumb-item active">Roles</li>
                </ol>
            </div>
        </div>
    </div>
</div>

<!-- Container-fluid starts-->
<div class="container-fluid">
    <div class="row">
        <!-- Roles Table -->
        <div class="col-sm-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5>User Roles</h5>
                    <button class="btn btn-primary" onclick="createRole()">
                        <i class="fa fa-plus me-2"></i>Create New Role
                    </button>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped" id="roles-table">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Role Name</th>
                                    <th>Permissions Count</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody id="roles-tbody">
                                <tr>
                                    <td colspan="4" class="text-center">Loading roles...</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Permissions Table -->
        <div class="col-sm-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5>System Permissions</h5>
                    <button class="btn btn-secondary" onclick="createPermission()">
                        <i class="fa fa-lock me-2"></i>Add Permission
                    </button>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered" id="permissions-table">
                            <thead class="bg-primary text-white">
                                <tr>
                                    <th>Module / Permission Name</th>
                                    <th style="width: 150px">Created At</th>
                                    <th style="width: 100px">Action</th>
                                </tr>
                            </thead>
                            <tbody id="permissions-tbody">
                                <!-- Loaded via AJAX -->
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal -->
<div class="modal fade" id="rbacModal" tabindex="-1" role="dialog" aria-labelledby="rbacModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content" id="rbacModalContent">
            <!-- Content loaded via AJAX -->
        </div>
    </div>
</div>

@push('scripts')
<script>
$(document).ready(function() {
    loadRoles();
    loadPermissions();
});

function loadRoles() {
    $.get("{{ route('admin.roles.index') }}", function(res) {
        if (res.success) {
            let html = '';
            res.data.forEach((role, i) => {
                const isAdmin = role.name === 'Admin' || role.name === 'Super Admin';
                html += `<tr>
                    <td>${i + 1}</td>
                    <td class="fw-bold text-primary">${role.name}</td>
                    <td><span class="badge badge-info">${role.permissions_count} Permissions</span></td>
                    <td>
                        <button class="tc-action btn btn-success btn-xs" onclick="editRole(${role.id})" title="Edit" aria-label="Edit" data-action="edit"><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i></button>
                        ${!isAdmin ? `<button class="tc-action btn btn-danger btn-xs" onclick="deleteRole(${role.id}, '${role.name}')" title="Delete" aria-label="Delete" data-action="delete"><i class="fa-solid fa-trash-can" aria-hidden="true"></i></button>` : ''}
                    </td>
                </tr>`;
            });
            $('#roles-tbody').html(html || '<tr><td colspan="4">No roles found</td></tr>');
        }
    });
}

function loadPermissions() {
    $.get("{{ route('admin.permissions.index') }}", function(res) {
        if (res.success) {
            let html = '';
            const grouped = {};
            res.data.forEach(p => {
                const mod = p.module || 'General';
                if (!grouped[mod]) grouped[mod] = [];
                grouped[mod].push(p);
            });

            Object.keys(grouped).forEach(module => {
                html += `<tr class="bg-light"><td colspan="3" class="fw-bold text-dark text-uppercase">${module} Module</td></tr>`;
                grouped[module].forEach(p => {
                    html += `<tr>
                        <td><code class="text-danger">${p.name}</code></td>
                        <td>${p.created_at}</td>
                        <td>
                            <button class="tc-action btn btn-outline-danger btn-xs" onclick="deletePermission(${p.id})" title="Delete" aria-label="Delete" data-action="delete"><i class="fa-solid fa-trash-can" aria-hidden="true"></i></button>
                        </td>
                    </tr>`;
                });
            });
            $('#permissions-tbody').html(html || '<tr><td colspan="3">No permissions found</td></tr>');
        }
    });
}

function createRole() {
    $.get("{{ route('admin.roles.create') }}", function(res) {
        $('#rbacModalContent').html(res.html);
        $('#rbacModal').modal('show');
        handleFormSubmit();
    });
}

function editRole(id) {
    $.get("{{ url('admin/roles') }}/" + id + "/edit", function(res) {
        $('#rbacModalContent').html(res.html);
        $('#rbacModal').modal('show');
        handleFormSubmit();
    });
}

function handleFormSubmit() {
    // Permission group toggle
    $(document).on('change', '.select-group', function() {
        const group = $(this).data('group');
        $(`.perm-${group}`).prop('checked', $(this).prop('checked'));
    });

    $('#role-form').on('submit', function(e) {
        e.preventDefault();
        const form = $(this);
        $.ajax({
            url: form.attr('action'),
            method: form.find('input[name="_method"]').val() || 'POST',
            data: form.serialize(),
            success: function(res) {
                $('#rbacModal').modal('hide');
                Swal.fire('Success', res.message, 'success');
                loadRoles();
            },
            error: function(xhr) {
                Swal.fire('Error', xhr.responseJSON.message || 'Failed to save', 'error');
            }
        });
    });

    $('#permission-form').on('submit', function(e) {
        e.preventDefault();
        $.ajax({
            url: $(this).attr('action'),
            method: 'POST',
            data: $(this).serialize(),
            success: function(res) {
                $('#rbacModal').modal('hide');
                Swal.fire('Success', res.message, 'success');
                loadPermissions();
            },
            error: function(xhr) {
                Swal.fire('Error', xhr.responseJSON.message || 'Failed to save', 'error');
            }
        });
    });
}

function deleteRole(id, name) {
    Swal.fire({
        title: 'Are you sure?',
        text: "You want to delete " + name + " role?",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Yes, delete it!'
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: "{{ url('admin/roles') }}/" + id,
                method: 'DELETE',
                data: { _token: "{{ csrf_token() }}" },
                success: function(res) {
                    Swal.fire('Deleted!', res.message, 'success');
                    loadRoles();
                }
            });
        }
    })
}

function deletePermission(id) {
    if(confirm('Delete this permission?')) {
        $.ajax({
            url: "{{ url('admin/permissions') }}/" + id,
            method: 'DELETE',
            data: { _token: "{{ csrf_token() }}" },
            success: function(res) {
                loadPermissions();
            }
        });
    }
}

function createPermission() {
    $.get("{{ route('admin.permissions.create') }}", function(res) {
        $('#rbacModalContent').html(res.html);
        $('#rbacModal').modal('show');
        handleFormSubmit();
    });
}
</script>
@endpush
@endsection
