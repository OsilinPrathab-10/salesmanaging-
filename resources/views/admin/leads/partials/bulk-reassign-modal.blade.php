<!-- Bulk Reassign Modal -->
<div class="modal fade" id="bulkReassignModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Bulk Reassign Leads</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="bulk-reassign-form" 
                  data-bulk-reassign-url="{{ route('admin.leads.bulk-reassign') }}"
                  data-users-url="{{ route('admin.users.list') }}">
                <div class="modal-body">
                    <div class="alert alert-info">
                        <i class="fa fa-info-circle"></i> You are about to reassign <strong id="bulk-count">0</strong>
                        lead(s).
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Assign To <span class="text-danger">*</span></label>
                        <select class="form-select" id="bulk-reassign-to-user" required>
                            <option value="">Select User...</option>
                            <!-- Will be populated via AJAX -->
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Reason (Optional)</label>
                        <textarea class="form-control" id="bulk-reassign-reason" rows="3"
                            placeholder="Enter reason for bulk reassignment..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning">
                        <i class="fa fa-exchange"></i> Reassign Selected
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>