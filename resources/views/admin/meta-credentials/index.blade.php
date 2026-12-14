@extends('layouts.master')

@section('title', 'Meta Credentials')

@section('main_content')
    <div class="container-fluid">
        <div class="page-title">
            <div class="row">
                <div class="col-6">
                    <h3>Meta Credentials</h3>
                </div>
                <div class="col-6">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}"><i data-feather="home"></i></a>
                        </li>
                        <li class="breadcrumb-item">Settings</li>
                        <li class="breadcrumb-item active">Meta Credentials</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <div class="container-fluid">
        <div class="row">
            <div class="col-sm-12">
                <div class="card">
                    <div class="card-header pb-0 d-flex justify-content-between align-items-center">
                        <h5>Meta App Credentials</h5>
                        <button class="btn btn-primary" onclick="openCreateModal()">
                            <i class="fa fa-plus"></i> Add New
                        </button>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table display table-hover" id="credentials-table">
                                <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th>App ID</th>
                                        <th>Page Name</th>
                                        <th>Page ID</th>
                                        <th>Status</th>
                                        <th>Updated At</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <!-- Data populated via AJAX -->
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal -->
    <div class="modal fade" id="credentialModal" tabindex="-1" role="dialog" aria-labelledby="credentialModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="credentialModalLabel">Add Meta Credential</h5>
                    <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="modal-body-content">
                    <!-- Form loads here -->
                </div>
                <div class="modal-footer">
                    <button class="btn btn-secondary" type="button" data-bs-dismiss="modal">Cancel</button>
                    <button class="btn btn-primary" type="button" onclick="saveCredential()">Save</button>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            $(document).ready(function () {
                loadCredentials();
            });

            function loadCredentials() {
                $.ajax({
                    url: "{{ route('admin.meta-credentials.index') }}",
                    type: "GET",
                    success: function (response) {
                        if (response.success) {
                            let rows = '';
                            if (response.data.length === 0) {
                                rows = '<tr><td colspan="7" class="text-center">No credentials found</td></tr>';
                            } else {
                                response.data.forEach(function (item) {
                                    let statusBadge = item.is_active
                                        ? '<span class="badge badge-success">Active</span>'
                                        : '<span class="badge badge-secondary">Inactive</span>';

                                    let updatedAt = new Date(item.updated_at).toLocaleDateString();

                                    rows += `<tr>
                                        <td><strong>${item.name}</strong></td>
                                        <td>${item.app_id}</td>
                                        <td>${item.page_name || '-'}</td>
                                        <td>${item.page_id}</td>
                                        <td style="cursor:pointer;" onclick="toggleStatus(${item.id})">${statusBadge}</td>
                                        <td>${updatedAt}</td>
                                        <td>
                                            <button class="tc-action btn btn-xs btn-info" onclick="editCredential(${item.id})" title="Edit" aria-label="Edit" data-action="edit"><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i></button>
                                            <button class="tc-action btn btn-xs btn-danger" onclick="deleteCredential(${item.id})" title="Delete" aria-label="Delete" data-action="delete"><i class="fa-solid fa-trash-can" aria-hidden="true"></i></button>
                                        </td>
                                    </tr>`;
                                });
                            }
                            $('#credentials-table tbody').html(rows);
                        }
                    }
                });
            }

            function openCreateModal() {
                $('#credentialModalLabel').text('Add Meta Credential');
                $.ajax({
                    url: "{{ route('admin.meta-credentials.create') }}", // We can use create method to return empty form or just load partial
                    // Actually, we can just load the partial with empty data. 
                    // Better yet, let's make a dedicated route or handle it in controller.
                    // For simplicity, I'll assume we can pass null to the edit view or use a specific create endpoint that returns the view.
                    // Wait, my controller doesn't have create() returning view.
                    // Let's modify the plan slightly: I'll hardcode the initial empty form load or fetch it.
                    // Actually, best to fetch empty form from server to keep CSRF tokens etc.
                    url: "{{ route('admin.meta-credentials.create') }}", // I need to add this route!
                    success: function (response) {
                        $('#modal-body-content').html(response.html);
                        $('#credentialModal').modal('show');
                    },
                    // Fallback if I didn't add create route in controller:
                    error: function () {
                        // Try to implement create in controller or just use edit with a trick?
                        // I will add create method to controller in next step just to be clean.
                    }
                });
            }

            // I need to update controller to have create() method return the view!
            // Or I can use a trick:
            function openCreateModal() {
                $('#credentialModalLabel').text('Add Meta Credential');
                // Simple client-side render would be complex with CSRF.
                // Let's call a helper or just reuse the partial rendering logic.
                // I will use a simple GET request to a new 'create' route.
                $.get("{{ route('admin.meta-credentials.create') }}", function (response) {
                    $('#modal-body-content').html(response.html);
                    $('#credentialModal').modal('show');
                });
            }

            function editCredential(id) {
                $('#credentialModalLabel').text('Edit Meta Credential');
                $.get("{{ url('admin/meta-credentials') }}/" + id + "/edit", function (response) {
                    if (response.success) {
                        $('#modal-body-content').html(response.html);
                        $('#credentialModal').modal('show');
                    }
                });
            }

            function saveCredential() {
                let form = $('#meta-credential-form');
                let id = form.find('input[name="id"]').val();
                let url = id ? "{{ url('admin/meta-credentials') }}/" + id : "{{ route('admin.meta-credentials.store') }}";
                let method = id ? 'PUT' : 'POST';

                $.ajax({
                    url: url,
                    type: method,
                    data: form.serialize(),
                    success: function (response) {
                        if (response.success) {
                            $('#credentialModal').modal('hide');
                            showNotify(response.message, 'success');
                            loadCredentials();
                        }
                    },
                    error: function (xhr) {
                        // simple error handling
                        let errors = xhr.responseJSON.errors;
                        let errorMessage = 'Something went wrong';
                        if (errors) {
                            errorMessage = Object.values(errors).flat().join('\n');
                        }
                        showNotify(errorMessage, 'danger');
                    }
                });
            }

            function deleteCredential(id) {
                if (confirm('Are you sure you want to delete this credential?')) {
                    $.ajax({
                        url: "{{ url('admin/meta-credentials') }}/" + id,
                        type: "DELETE",
                        data: { _token: "{{ csrf_token() }}" },
                        success: function (response) {
                            if (response.success) {
                                showNotify(response.message, 'success');
                                loadCredentials();
                            }
                        }
                    });
                }
            }

            function toggleStatus(id) {
                $.post("{{ url('admin/meta-credentials') }}/" + id + "/toggle-status", { _token: "{{ csrf_token() }}" }, function (response) {
                    if (response.success) {
                        showNotify(response.message, 'success');
                        loadCredentials();
                    }
                });
            }
        </script>
    @endpush
@endsection