@extends('layouts.master')

@section('title', 'Marketing & Agency Teams')

@section('css')
    <!-- Datatables css-->
    <link rel="stylesheet" type="text/css" href="{{ asset('assets/css/vendors/datatables.css') }}">
    <link rel="stylesheet" type="text/css" href="{{ asset('assets/css/vendors/sweetalert2.css') }}">
@endsection

@section('main_content')
    <div class="container-fluid">
        <div class="page-title">
            <div class="row">
                <div class="col-6">
                    <h3>Marketing & Agency Teams</h3>
                </div>
                <div class="col-6">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">
                                <svg class="stroke-icon">
                                    <use href="{{ asset('assets/svg/icon-sprite.svg#stroke-home') }}"></use>
                                </svg></a></li>
                        <li class="breadcrumb-item">Management</li>
                        <li class="breadcrumb-item active">Marketing Teams</li>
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
                    <div class="card-header pb-0 card-no-border d-flex justify-content-between align-items-center">
                        <h4>Manage Teams</h4>
                        <button class="btn btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#createTeamModal">
                            <i class="fa fa-plus me-1"></i> Add New Team
                        </button>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="display" id="teams-table">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Team Name</th>
                                        <th>Type</th>
                                        <th>Users</th>
                                        <th>Campaigns</th>
                                        <th>Created At</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Container-fluid Ends-->

    <!-- Create Team Modal -->
    <div class="modal fade" id="createTeamModal" tabindex="-1" aria-labelledby="createTeamModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="createTeamModalLabel">Create New Team</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="create-team-form">
                    @csrf
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="name" class="form-label">Team Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="name" name="name" required>
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="is_internal" name="is_internal" value="1">
                                <label class="form-check-label" for="is_internal">
                                    Internal Team <small class="text-muted">(Check if this is an in-house team vs outsourced agency)</small>
                                </label>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Create Team</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Team Modal -->
    <div class="modal fade" id="editTeamModal" tabindex="-1" aria-labelledby="editTeamModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editTeamModalLabel">Edit Team</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="edit-team-form">
                    @csrf
                    @method('PUT')
                    <input type="hidden" id="edit_team_id" name="id">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="edit_name" class="form-label">Team Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="edit_name" name="name" required>
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="edit_is_internal" name="is_internal" value="1">
                                <label class="form-check-label" for="edit_is_internal">
                                    Internal Team <small class="text-muted">(Check if this is an in-house team vs outsourced agency)</small>
                                </label>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update Team</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

@endsection

@push('scripts')
    <!-- Datatables js-->
    <script src="{{ asset('assets/js/datatable/datatables/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('assets/js/sweet-alert/sweetalert2.all.min.js') }}"></script>

    <script>
        $(document).ready(function() {
            // Setup CSRF Token for AJAX
            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                }
            });

            // Initialize DataTable
            const table = $('#teams-table').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: "{{ route('admin.marketing-teams.index') }}",
                    data: function(d) {
                        d.search = d.search.value;
                    }
                },
                columns: [
                    { data: 'id', name: 'id' },
                    { data: 'name', name: 'name' },
                    { 
                        data: 'is_internal', 
                        name: 'is_internal',
                        render: function(data) {
                            return data ? '<span class="badge badge-light-success">Internal</span>' : '<span class="badge badge-light-primary">Outsourced</span>';
                        }
                    },
                    { data: 'users_count', name: 'users_count' },
                    { data: 'campaigns_count', name: 'campaigns_count' },
                    { data: 'created_at', name: 'created_at' },
                    {
                        data: null,
                        orderable: false,
                        searchable: false,
                        render: function(data, type, row) {
                            return `
                                <ul class="action">
                                    <li class="edit"> <a href="#" class="tc-action edit-team" data-id="${row.id}" title="Edit" aria-label="Edit" data-action="edit"><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i></a></li>
                                    <li class="delete"><a href="#" class="tc-action delete-team" data-id="${row.id}" title="Delete" aria-label="Delete" data-action="delete"><i class="fa-solid fa-trash-can" aria-hidden="true"></i></a></li>
                                </ul>
                            `;
                        }
                    }
                ],
                order: [[0, 'desc']],
                language: {
                    search: "_INPUT_",
                    searchPlaceholder: "Search teams...",
                }
            });

            // Handle Create Form Submit
            $('#create-team-form').on('submit', function(e) {
                e.preventDefault();
                $('.is-invalid').removeClass('is-invalid');
                $('.invalid-feedback').text('');

                $.ajax({
                    url: "{{ route('admin.marketing-teams.store') }}",
                    method: 'POST',
                    data: $(this).serialize(),
                    success: function(response) {
                        $('#createTeamModal').modal('hide');
                        $('#create-team-form')[0].reset();
                        table.ajax.reload();
                        
                        Swal.fire({
                            icon: 'success',
                            title: 'Success!',
                            text: response.message,
                            timer: 2000,
                            showConfirmButton: false
                        });
                    },
                    error: function(xhr) {
                        if (xhr.status === 422) {
                            let errors = xhr.responseJSON.errors;
                            Object.keys(errors).forEach(function(key) {
                                let input = $(`#${key}`);
                                input.addClass('is-invalid');
                                input.siblings('.invalid-feedback').text(errors[key][0]);
                            });
                        } else {
                            Swal.fire('Error', 'Something went wrong', 'error');
                        }
                    }
                });
            });

            // Handle Edit Button Click
            $(document).on('click', '.edit-team', function(e) {
                e.preventDefault();
                let id = $(this).data('id');
                let url = "{{ route('admin.marketing-teams.edit', ':id') }}".replace(':id', id);
                
                $.get(url, function(response) {
                    if (response.success) {
                        $('#edit_team_id').val(response.data.id);
                        $('#edit_name').val(response.data.name);
                        $('#edit_is_internal').prop('checked', response.data.is_internal);
                        $('#editTeamModal').modal('show');
                    }
                });
            });

            // Handle Edit Form Submit
            $('#edit-team-form').on('submit', function(e) {
                e.preventDefault();
                $('.is-invalid').removeClass('is-invalid');
                $('.invalid-feedback').text('');

                let id = $('#edit_team_id').val();
                let url = "{{ route('admin.marketing-teams.update', ':id') }}".replace(':id', id);

                $.ajax({
                    url: url,
                    method: 'POST', // Method Override is handled by @method('PUT')
                    data: $(this).serialize(),
                    success: function(response) {
                        $('#editTeamModal').modal('hide');
                        table.ajax.reload(null, false);
                        
                        Swal.fire({
                            icon: 'success',
                            title: 'Success!',
                            text: response.message,
                            timer: 2000,
                            showConfirmButton: false
                        });
                    },
                    error: function(xhr) {
                        if (xhr.status === 422) {
                            let errors = xhr.responseJSON.errors;
                            Object.keys(errors).forEach(function(key) {
                                let input = $(`#edit_${key}`);
                                input.addClass('is-invalid');
                                input.siblings('.invalid-feedback').text(errors[key][0]);
                            });
                        } else {
                            Swal.fire('Error', 'Something went wrong', 'error');
                        }
                    }
                });
            });

            // Handle Delete Button Click
            $(document).on('click', '.delete-team', function(e) {
                e.preventDefault();
                let id = $(this).data('id');
                let url = "{{ route('admin.marketing-teams.destroy', ':id') }}".replace(':id', id);

                Swal.fire({
                    title: 'Are you sure?',
                    text: "You won't be able to revert this!",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                    confirmButtonText: 'Yes, delete it!'
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.ajax({
                            url: url,
                            method: 'DELETE',
                            success: function(response) {
                                table.ajax.reload(null, false);
                                Swal.fire('Deleted!', response.message, 'success');
                            },
                            error: function(xhr) {
                                let msg = xhr.responseJSON?.message || 'Something went wrong';
                                Swal.fire('Error', msg, 'error');
                            }
                        });
                    }
                });
            });
        });
    </script>
@endpush
