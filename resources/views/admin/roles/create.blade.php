@extends('layouts.master')

@section('main_content')
<div class="container-fluid">
    <div class="page-title">
        <div class="row">
            <div class="col-6">
                <h3>Create New Role</h3>
            </div>
            <div class="col-6 text-end">
                <a href="{{ route('admin.roles.index') }}" class="btn btn-secondary btn-sm">
                    <i class="fa fa-arrow-left"></i> Back to Roles
                </a>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
    <div class="row">
        <div class="col-sm-12">
            <div class="card">
                <div class="card-body">
                    <form action="{{ route('admin.roles.store') }}" method="POST">
                        @csrf
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <label class="form-label font-weight-bold">Role Name</label>
                                <input type="text" name="name" class="form-control" placeholder="Enter Role Name (e.g. Regional Manager)" required>
                                @error('name')
                                <small class="text-danger">{{ $message }}</small>
                                @enderror
                            </div>
                        </div>

                        <h5 class="mb-3 border-bottom pb-2">Assign Permissions</h3>

                        <div class="row g-4">
                            @foreach($permissions as $group => $perms)
                            <div class="col-md-4">
                                <div class="permission-card border rounded p-3">
                                    <div class="d-flex justify-content-between align-items-center mb-2 border-bottom pb-1">
                                        <h6 class="text-capitalize mb-0 font-weight-bold text-primary">{{ $group }} Management</h6>
                                        <div class="form-check">
                                            <input type="checkbox" class="form-check-input select-all-group" id="group-{{ $group }}">
                                            <label class="form-check-label small" for="group-{{ $group }}">Select All</label>
                                        </div>
                                    </div>
                                    <div class="permission-list d-grid gap-2">
                                        @foreach($perms as $permission)
                                        <div class="form-check">
                                            <input type="checkbox" name="permissions[]" value="{{ $permission->name }}" 
                                                   class="form-check-input group-{{ $group }}-item" 
                                                   id="perm-{{ $permission->id }}">
                                            <label class="form-check-label text-capitalize" for="perm-{{ $permission->id }}">
                                                {{ str_replace('-', ' ', $permission->name) }}
                                            </label>
                                        </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                            @endforeach
                        </div>

                        <div class="mt-5 text-end">
                            <button type="submit" class="btn btn-primary">
                                <i class="fa fa-save"></i> Create Role
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
$(document).ready(function() {
    $('.select-all-group').on('change', function() {
        const groupId = $(this).attr('id');
        $(`.${groupId}-item`).prop('checked', $(this).prop('checked'));
    });
});
</script>
@endpush
@endsection
