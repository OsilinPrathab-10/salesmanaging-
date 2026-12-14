<div class="modal-header">
    <h5 class="modal-title">Bulk Import Leads</h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
</div>
<form id="import-leads-form" enctype="multipart/form-data">
    <div class="modal-body">
        <div class="alert alert-info">
            <i class="fa fa-info-circle"></i>
            <strong>Instructions:</strong>
            <ul class="mb-0 mt-2">
                <li>Download the sample template to see the required format</li>
                <li>Fill in your lead data following the template structure</li>
                <li>Required fields: <strong>full_name, phone, source_platform</strong></li>
                <li>Supported formats: Excel (.xlsx, .xls) or CSV (.csv)</li>
                <li>Maximum file size: 5MB</li>
            </ul>
        </div>

        <div class="mb-3">
            <label class="form-label">Download Sample Template</label>
            <div>
                <a href="{{ route('admin.leads.import.template') }}" class="btn btn-success btn-sm">
                    <i class="fa fa-download"></i> Download Template
                </a>
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label">Select File <span class="text-danger">*</span></label>
            <input type="file" class="form-control" name="file" id="import-file" accept=".xlsx,.xls,.csv" required>
            <small class="text-muted">Accepted formats: .xlsx, .xls, .csv (Max: 5MB)</small>
        </div>

        <div class="mb-3">
            <label class="form-label">Assign To Sales User (Optional)</label>
            <select class="form-select" name="assigned_to" id="import-assigned-to">
                <option value="">Auto-Assign (Based on load balance)</option>
                @foreach($users as $user)
                    <option value="{{ $user->id }}">{{ $user->name }}</option>
                @endforeach
            </select>
            <small class="text-muted">If no user is selected, leads will be auto-assigned.</small>
        </div>

        <div id="import-progress" class="mb-3" style="display: none;">
            <div class="progress">
                <div class="progress-bar progress-bar-striped progress-bar-animated" role="progressbar"
                    style="width: 100%">
                    Importing...
                </div>
            </div>
        </div>

        <div id="import-errors" class="alert alert-danger" style="display: none;">
            <h6>Import Errors:</h6>
            <ul id="error-list"></ul>
        </div>

        <div id="import-success" class="alert alert-success" style="display: none;">
            <i class="fa fa-check-circle"></i> <span id="success-message"></span>
        </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary" id="import-submit-btn">
            <i class="fa fa-upload"></i> Import Leads
        </button>
    </div>
</form>

<script>
    $('#import-leads-form').on('submit', function (e) {
        e.preventDefault();

        const formData = new FormData(this);
        const submitBtn = $('#import-submit-btn');
        const progressDiv = $('#import-progress');
        const errorsDiv = $('#import-errors');
        const successDiv = $('#import-success');

        // Reset displays
        errorsDiv.hide();
        successDiv.hide();
        $('#error-list').empty();

        // Show progress
        submitBtn.prop('disabled', true);
        progressDiv.show();

        $.ajax({
            url: '{{ route("admin.leads.import") }}',
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            success: function (response) {
                progressDiv.hide();
                submitBtn.prop('disabled', false);

                if (response.success) {
                    successDiv.show();
                    $('#success-message').text(response.message);

                    // Reset form
                    $('#import-leads-form')[0].reset();

                    // Reload leads table after 2 seconds
                    setTimeout(function () {
                        $('#leadModal').modal('hide');
                        if (typeof loadLeads === 'function') {
                            loadLeads();
                        }
                        showToast(response.message, 'success');
                    }, 2000);
                }
            },
            error: function (xhr) {
                progressDiv.hide();
                submitBtn.prop('disabled', false);

                if (xhr.status === 422) {
                    const response = xhr.responseJSON;

                    if (response.errors && response.errors.length > 0) {
                        errorsDiv.show();
                        response.errors.forEach(function (error) {
                            $('#error-list').append('<li>' + error + '</li>');
                        });

                        if (response.stats) {
                            $('#error-list').append('<li><strong>Summary: ' + response.stats.success + ' succeeded, ' + response.stats.failed + ' failed</strong></li>');
                        }
                    } else if (response.message) {
                        showToast(response.message, 'error');
                    }
                } else {
                    const errorMsg = xhr.responseJSON?.message || 'Error importing file';
                    showToast(errorMsg, 'error');
                }
            }
        });
    });
</script>