<div class="modal-header">
    <h5 class="modal-title">Edit Team</h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
</div>
<form id="edit-team-form" data-team-id="{{ $team->id }}">
    @csrf
    @method('PUT')
    <div class="modal-body">
        <div class="row">
            <div class="col-md-12 mb-3">
                <label for="edit_name" class="form-label">Team Name <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="edit_name" name="name" value="{{ $team->name }}" required>
            </div>

            <div class="col-md-12 mb-3">
                <label for="edit_description" class="form-label">Description</label>
                <textarea class="form-control" id="edit_description" name="description" rows="3">{{ $team->description }}</textarea>
            </div>

            <div class="col-md-12 mb-3">
                <label for="edit_team_lead_id" class="form-label">Team Lead</label>
                <select class="form-select" id="edit_team_lead_id" name="team_lead_id">
                    <option value="">Select Team Lead...</option>
                    @foreach($teamLeads as $lead)
                        <option value="{{ $lead->id }}" {{ $team->team_lead_id == $lead->id ? 'selected' : '' }}>
                            {{ $lead->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-12 mb-3">
                <label class="form-label">Current Members ({{ $team->members->count() }})</label>
                <div class="list-group" style="max-height: 200px; overflow-y: auto;">
                    @forelse($team->members as $member)
                        <div class="list-group-item d-flex justify-content-between align-items-center">
                            <div>
                                <strong>{{ $member->name }}</strong>
                                <span class="badge badge-light-{{ $member->pivot->role == 'lead' ? 'primary' : 'secondary' }} ms-2">
                                    {{ ucfirst($member->pivot->role) }}
                                </span>
                            </div>
                            <button type="button" class="btn btn-sm btn-danger" onclick="removeMember({{ $team->id }}, {{ $member->id }})">
                                <i class="fa fa-times"></i>
                            </button>
                        </div>
                    @empty
                        <div class="list-group-item text-muted">No members yet</div>
                    @endforelse
                </div>
                <button type="button" class="btn btn-sm btn-success mt-2" onclick="openAddMemberModal({{ $team->id }})">
                    <i class="fa fa-plus"></i> Add Member
                </button>
            </div>

            <div class="col-md-12 mb-3">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="edit_is_active" name="is_active" value="1" {{ $team->is_active ? 'checked' : '' }}>
                    <label class="form-check-label" for="edit_is_active">
                        Active
                    </label>
                </div>
            </div>
        </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary">Update Team</button>
    </div>
</form>
