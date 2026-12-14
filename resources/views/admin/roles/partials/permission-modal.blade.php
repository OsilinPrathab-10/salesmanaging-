<div class="modal-header">
    <h5 class="modal-title">Add New Permission</h5>
    <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<form id="permission-form" action="{{ route('admin.permissions.store') }}" method="POST">
    @csrf
    <div class="modal-body">
        <div class="mb-3">
            <label class="form-label text-dark">Permission Name</label>
            <input type="text" name="name" class="form-control" placeholder="module.action (e.g. leads.view_all)" required>
            <small class="text-muted">Use dots to group (e.g. 'leads.create', 'users.edit')</small>
        </div>
    </div>
    <div class="modal-footer">
        <button class="btn btn-secondary" type="button" data-bs-dismiss="modal">Close</button>
        <button class="btn btn-primary" type="submit">Save Permission</button>
    </div>
</form>
