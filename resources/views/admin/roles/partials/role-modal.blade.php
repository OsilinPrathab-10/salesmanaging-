<div class="modal-header">
    <h5 class="modal-title" id="rbacModalLabel">{{ isset($role) ? 'Edit Role' : 'Create Role' }}</h5>
    <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<form id="role-form" action="{{ isset($role) ? route('admin.roles.update', $role->id) : route('admin.roles.store') }}" method="POST">
    @csrf
    @if(isset($role)) @method('PUT') @endif
    <div class="modal-body">
        <div class="mb-3">
            <label class="form-label">Role Name</label>
            <input type="text" name="name" class="form-control" value="{{ $role->name ?? '' }}" required placeholder="Enter role name">
        </div>

        <h6 class="mt-4 mb-2">Permissions</h6>
        <div class="row" style="max-height: 400px; overflow-y: auto;">
            @foreach($permissions as $group => $perms)
                <div class="col-12 mt-3">
                    <div class="d-flex justify-content-between align-items-center bg-primary p-2 text-white">
                        <span class="text-uppercase fw-bold">{{ $group }} Module</span>
                        <div class="form-check form-switch mb-0">
                            <input class="form-check-input select-group" type="checkbox" data-group="{{ $group }}" id="g-{{ $group }}">
                            <label class="form-check-label text-white" for="g-{{ $group }}">Select All</label>
                        </div>
                    </div>
                </div>
                @foreach($perms as $permission)
                    <div class="col-md-4 mt-2">
                        <div class="form-check">
                            <input class="form-check-input perm-{{ $group }}" type="checkbox" name="permissions[]" value="{{ $permission->name }}" id="p-{{ $permission->id }}" 
                                {{ isset($rolePermissions) && in_array($permission->name, $rolePermissions) ? 'checked' : '' }}>
                            <label class="form-check-label" for="p-{{ $permission->id }}">
                                {{ str_replace(['-', '.'], ' ', $permission->name) }}
                            </label>
                        </div>
                    </div>
                @endforeach
            @endforeach
        </div>
    </div>
    <div class="modal-footer">
        <button class="btn btn-secondary" type="button" data-bs-dismiss="modal">Close</button>
        <button class="btn btn-primary" type="submit">Save Changes</button>
    </div>
</form>
