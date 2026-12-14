<div class="modal-header">
    <h5 class="modal-title">Create New Team</h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
</div>
<form id="create-team-form">
    @csrf
    <div class="modal-body">
        <div class="row">
            <div class="col-md-12 mb-3">
                <label for="name" class="form-label">Team Name <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="name" name="name" required>
            </div>

            <div class="col-md-12 mb-3">
                <label for="description" class="form-label">Description</label>
                <textarea class="form-control" id="description" name="description" rows="3"></textarea>
            </div>

            <div class="col-md-12 mb-3">
                <label for="team_lead_id" class="form-label">Team Lead</label>
                <select class="form-select" id="team_lead_id" name="team_lead_id">
                    <option value="">Select Team Lead...</option>
                    @foreach($teamLeads as $lead)
                        <option value="{{ $lead->id }}">{{ $lead->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-12 mb-3">
                <label for="members" class="form-label">Team Members</label>
                <select class="form-select" id="members" name="members[]" multiple size="5">
                    @foreach($salesUsers as $user)
                        <option value="{{ $user->id }}">{{ $user->name }}</option>
                    @endforeach
                </select>
                <small class="text-muted">Hold Ctrl/Cmd to select multiple members</small>
            </div>

            <div class="col-md-12 mb-3">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1" checked>
                    <label class="form-check-label" for="is_active">
                        Active
                    </label>
                </div>
            </div>
        </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary">Create Team</button>
    </div>
</form>

<link rel="stylesheet" type="text/css" href="{{ asset('assets/css/vendors/select2.css') }}">
<script src="{{ asset('assets/js/select2/select2.full.min.js') }}"></script>
<script>
    $(document).ready(function () {
        // Initialize Select2
        $('#members').select2({
            dropdownParent: $('#create-team-form').parent(),
            placeholder: "Select Team Members",
            allowClear: true,
            width: '100%'
        });

        $('#create-team-form').on('submit', function (e) {
            e.preventDefault();

            $.ajax({
                url: '{{ route("admin.teams.store") }}',
                method: 'POST',
                data: $(this).serialize(),
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: function (response) {
                    if (response.success) {
                        $('#teamModal').modal('hide');
                        showToast(response.message, 'success');
                        loadTeams();
                    }
                },
                error: function (xhr) {
                    if (xhr.status === 422) {
                        let errors = xhr.responseJSON.errors;
                        // Display errors...
                        Object.keys(errors).forEach(function (key) {
                            // Handle array names like members[] -> members
                            let fieldName = key.replace(/\.\d+/, '');
                            let input = $(`[name="${fieldName}"], [name="${fieldName}[]"]`);

                            // For select2, we need to target the container
                            if (input.hasClass('select2-hidden-accessible')) {
                                input.next('.select2').after(`<div class="invalid-feedback d-block">${errors[key][0]}</div>`);
                            } else {
                                input.addClass('is-invalid');
                                input.siblings('.invalid-feedback').text(errors[key][0]);
                                if (input.length === 0) { // Fallback for specialized inputs
                                    $(`#${fieldName}`).addClass('is-invalid').after(`<div class="invalid-feedback">${errors[key][0]}</div>`);
                                }
                            }
                        });
                    } else {
                        showToast('Error creating team', 'error');
                    }
                }
            });
        });
    });
</script>