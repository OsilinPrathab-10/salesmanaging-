@extends('layouts.master')

@section('main_content')
{{-- ════════════════════════════════════════════════
     Page Header
════════════════════════════════════════════════ --}}
<div class="container-fluid">
    <div class="page-title">
        <div class="row">
            <div class="col-6">
                <h3>Stage SLA Configuration</h3>
                <p class="text-muted small mb-0">Set the maximum days a lead should spend in each pipeline stage before triggering an alert.</p>
            </div>
            <div class="col-6">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}"><i data-feather="home"></i></a></li>
                    <li class="breadcrumb-item"><a href="#">SLA</a></li>
                    <li class="breadcrumb-item active">Stage Config</li>
                </ol>
            </div>
        </div>
    </div>
</div>

{{-- ════════════════════════════════════════════════
     Styles
════════════════════════════════════════════════ --}}
<style>
    .sla-badge-days {
        font-size: 13px; font-weight: 700;
        padding: 4px 10px; border-radius: 20px;
    }
    .sla-badge-target { background: #d4edda; color: #155724; }
    .sla-badge-alert  { background: #fff3cd; color: #856404; }
    .sla-badge-none   { background: #f8d7da; color: #721c24; }

    .stage-row:hover { background: rgba(115,102,255,.04); }
    .stage-row td    { vertical-align: middle; }

    .sla-toggle { cursor: pointer; }
    .status-dot {
        width: 10px; height: 10px; border-radius: 50%; display: inline-block; margin-right: 6px;
    }
    .dot-active   { background: #28a745; }
    .dot-inactive { background: #dc3545; }

    #sla-table thead th {
        background: linear-gradient(135deg, #3d2c8d 0%, #7366ff 100%);
        color: #fff; font-size: 11.5px; text-transform: uppercase;
        letter-spacing: .4px; white-space: nowrap;
        border-color: rgba(255,255,255,.15) !important;
    }

    .edit-inline { display: none; }
    .edit-inline input[type="number"] { width: 80px; }
</style>

{{-- ════════════════════════════════════════════════
     Info Banner
════════════════════════════════════════════════ --}}
<div class="container-fluid">
    <div class="alert alert-info d-flex align-items-start gap-2 py-2 mb-3" role="alert">
        <i class="fa fa-info-circle mt-1 fs-6"></i>
        <div>
            <strong>How it works:</strong>
            Each row represents a parent lead status (pipeline stage). Set <em>Target Days</em> (acceptable max) and
            <em>Alert Days</em> (when the daily job flags the lead overdue). The <code>sla:process-stage-overdue</code>
            command runs every night at 00:05 and sets <code>stage_overdue = true</code> for breaching leads.
        </div>
    </div>

    {{-- ── Action Bar ── --}}
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <span class="badge bg-secondary" id="total-count">Loading…</span>
            &nbsp; stages configured
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-outline-warning btn-sm" id="btn-reset-defaults">
                <i class="fa fa-refresh me-1"></i> Reset to Spec Defaults
            </button>
            <button class="btn btn-primary btn-sm" id="btn-run-dry">
                <i class="fa fa-eye me-1"></i> Dry-Run SLA Check
            </button>
        </div>
    </div>

    {{-- ── Stage SLA Table ── --}}
    <div class="card">
        <div class="card-header pb-0">
            <h5 class="mb-0"><i class="fa fa-clock-o me-2 text-primary"></i>Per-Stage SLA Rules</h5>
            <small class="text-muted">One row per parent lead status. Changes are saved immediately on click.</small>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-bordered mb-0" id="sla-table">
                    <thead>
                        <tr>
                            <th style="min-width:160px;">Pipeline Stage</th>
                            <th class="text-center" style="min-width:120px;">Target Days</th>
                            <th class="text-center" style="min-width:120px;">Alert At (Days)</th>
                            <th class="text-center" style="min-width:90px;">Active</th>
                            <th class="text-center" style="min-width:110px;">Notify Manager</th>
                            <th class="text-center" style="min-width:130px;">Notify Specific User</th>
                            <th class="text-center" style="min-width:110px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="sla-tbody">
                        <tr>
                            <td colspan="6" class="text-center py-4">
                                <span class="spinner-border spinner-border-sm text-primary"></span>
                                Loading stage configurations...
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- ════════════════════════════════════════════════
     Edit Modal
════════════════════════════════════════════════ --}}
<div class="modal fade" id="editSlaModal" tabindex="-1" aria-labelledby="editSlaModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editSlaModalLabel">
                    <i class="fa fa-pencil me-2 text-primary"></i> Edit Stage SLA
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="edit-config-id">
                <input type="hidden" id="edit-status-id">

                <div class="mb-3">
                    <label class="form-label fw-semibold">Pipeline Stage</label>
                    <p class="form-control-plaintext fw-bold text-primary" id="edit-stage-name"></p>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold" for="edit-target-days">
                        Target Days <small class="text-muted">(acceptable max in stage)</small>
                    </label>
                    <input type="number" class="form-control" id="edit-target-days" min="1" max="365" required>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold" for="edit-alert-days">
                        Alert At (Days) <small class="text-muted">(triggers overdue flag)</small>
                    </label>
                    <input type="number" class="form-control" id="edit-alert-days" min="1" max="365" required>
                    <div class="form-text">Usually <strong>Target Days + 1</strong>.</div>
                </div>

                <div class="mb-2 form-check form-switch">
                    <input class="form-check-input" type="checkbox" id="edit-is-active" checked>
                    <label class="form-check-label" for="edit-is-active">SLA Active</label>
                </div>

                <div class="mb-3 form-check form-switch">
                    <input class="form-check-input" type="checkbox" id="edit-notify-manager">
                    <label class="form-check-label" for="edit-notify-manager">Notify Manager on Breach</label>
                    <div class="form-text">Assigned Sales User is notified automatically. Enable this to CC their Manager.</div>
                </div>

                <div class="mb-0">
                    <label class="form-label fw-semibold" for="edit-notify-user-id">
                        Notify Specific User <small class="text-muted">(Optional)</small>
                    </label>
                    <select class="form-select" id="edit-notify-user-id">
                        <option value="">-- Do not notify specific user --</option>
                        @foreach($nonSalesUsers as $user)
                            <option value="{{ $user->id }}">{{ $user->name }}</option>
                        @endforeach
                    </select>
                    <div class="form-text">This user will be notified in addition to the sales executive.</div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary btn-sm" id="btn-save-edit">
                    <i class="fa fa-save me-1"></i> Save
                </button>
            </div>
        </div>
    </div>
</div>

{{-- ════════════════════════════════════════════════
     JavaScript
════════════════════════════════════════════════ --}}
@push('scripts')
<script>
const ROUTES = {
    data:          '{{ route('admin.sla.stage.index') }}',
    store:         '{{ route('admin.sla.stage.store') }}',
    update:        (id) => `/admin/sla/stage-config/${id}`,
    toggleActive:  (id) => `/admin/sla/stage-config/${id}/toggle-active`,
    destroy:       (id) => `/admin/sla/stage-config/${id}`,
    resetDefaults: '{{ route('admin.sla.stage.reset-defaults') }}',
};

const token = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

// ── Load table data ─────────────────────────────────────────────────────────
async function loadTable() {
    try {
        const res  = await fetch(ROUTES.data, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        const json = await res.json();
        renderTable(json.data ?? []);
    } catch (e) {
        document.getElementById('sla-tbody').innerHTML =
            '<tr><td colspan="6" class="text-center text-danger py-3">Failed to load data.</td></tr>';
    }
}

// ── Render rows ──────────────────────────────────────────────────────────────
function renderTable(rows) {
    const tbody = document.getElementById('sla-tbody');
    document.getElementById('total-count').textContent = rows.length;

    if (! rows.length) {
        tbody.innerHTML = '<tr><td colspan="6" class="text-center py-4 text-muted">No parent lead statuses found.</td></tr>';
        return;
    }

    tbody.innerHTML = rows.map(r => {
        const configured = r.has_config;
        const targetBadge = configured
            ? `<span class="sla-badge-days sla-badge-target">${r.target_days} day(s)</span>`
            : `<span class="sla-badge-days sla-badge-none">Not set</span>`;
        const alertBadge = configured
            ? `<span class="sla-badge-days sla-badge-alert">${r.alert_days} day(s)</span>`
            : `<span class="sla-badge-days sla-badge-none">—</span>`;
        const activeDot = r.is_active
            ? `<span class="status-dot dot-active"></span><span class="text-success">Active</span>`
            : `<span class="status-dot dot-inactive"></span><span class="text-danger">Inactive</span>`;
        const managerBadge = r.notify_manager
            ? `<span class="badge bg-warning text-dark">Yes</span>`
            : `<span class="badge bg-light text-muted">No</span>`;
        const specificUserBadge = r.notify_user_id
            ? `<span class="badge bg-info text-dark">${r.notify_user_name}</span>`
            : `<span class="text-muted">—</span>`;

        return `
        <tr class="stage-row"
            data-status-id="${r.status_id}"
            data-config-id="${r.config_id ?? ''}"
            data-status-name="${r.status_name}"
            data-target="${r.target_days ?? ''}"
            data-alert="${r.alert_days ?? ''}"
            data-active="${r.is_active ? '1' : '0'}"
            data-notify="${r.notify_manager ? '1' : '0'}"
            data-notify-user="${r.notify_user_id ?? ''}"
        >
            <td>
                <strong>${r.status_name}</strong>
                <br><small class="text-muted">${r.status_slug}</small>
            </td>
            <td class="text-center">${targetBadge}</td>
            <td class="text-center">${alertBadge}</td>
            <td class="text-center">
                ${configured
                    ? `<button class="btn btn-sm btn-link sla-toggle p-0" onclick="toggleActive(${r.config_id}, this)">${activeDot}</button>`
                    : `<span class="text-muted">—</span>`
                }
            </td>
            <td class="text-center">${configured ? managerBadge : '<span class="text-muted">—</span>'}</td>
            <td class="text-center">${configured ? specificUserBadge : '<span class="text-muted">—</span>'}</td>
            <td class="text-center">
                <button aria-label="${configured ? 'Edit SLA' : 'Set SLA'}" title="${configured ? 'Edit SLA' : 'Set SLA'}" data-action="edit" class="btn tc-action btn-sm btn-outline-primary py-0" onclick="openEdit(this.closest('tr'))">
                    <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i>
                </button>
                ${configured ? `<button class="tc-action btn btn-sm btn-outline-danger py-0 ms-1" onclick="removeConfig(${r.config_id})" title="Delete" aria-label="Delete" data-action="delete"><i class="fa-solid fa-trash-can" aria-hidden="true"></i></button>` : ''}
            </td>
        </tr>`;
    }).join('');
}

// ── Open edit modal ──────────────────────────────────────────────────────────
function openEdit(row) {
    document.getElementById('edit-config-id').value   = row.dataset.configId;
    document.getElementById('edit-status-id').value   = row.dataset.statusId;
    document.getElementById('edit-stage-name').textContent = row.dataset.statusName;
    document.getElementById('edit-target-days').value = row.dataset.target || '';
    document.getElementById('edit-alert-days').value  = row.dataset.alert  || '';
    document.getElementById('edit-is-active').checked    = row.dataset.active === '1';
    document.getElementById('edit-notify-manager').checked = row.dataset.notify === '1';
    document.getElementById('edit-notify-user-id').value = row.dataset.notifyUser || '';

    new bootstrap.Modal(document.getElementById('editSlaModal')).show();
}

// ── Save edit ────────────────────────────────────────────────────────────────
document.getElementById('btn-save-edit').addEventListener('click', async () => {
    const configId  = document.getElementById('edit-config-id').value;
    const statusId  = document.getElementById('edit-status-id').value;
    const target    = parseInt(document.getElementById('edit-target-days').value);
    const alert     = parseInt(document.getElementById('edit-alert-days').value);
    const isActive  = document.getElementById('edit-is-active').checked ? 1 : 0;
    const notifyMgr = document.getElementById('edit-notify-manager').checked ? 1 : 0;
    const notifyUserId = document.getElementById('edit-notify-user-id').value;

    if (! target || ! alert || alert < target) {
        Swal.fire('Validation Error', 'Alert Days must be ≥ Target Days.', 'error');
        return;
    }

    const isUpdate = !!configId;
    const url    = isUpdate ? ROUTES.update(configId) : ROUTES.store;
    const method = isUpdate ? 'PUT' : 'POST';

    const body = new URLSearchParams({
        lead_status_id: statusId,
        target_days:    target,
        alert_days:     alert,
        is_active:      isActive,
        notify_manager: notifyMgr,
        notify_user_id: notifyUserId,
        _token:         token,
    });

    try {
        const res  = await fetch(url, { method, body, headers: { 'X-CSRF-TOKEN': token } });
        const json = await res.json();

        if (json.success) {
            Swal.fire('Success', json.message, 'success');
            bootstrap.Modal.getInstance(document.getElementById('editSlaModal')).hide();
            loadTable();
        } else {
            Swal.fire('Error', json.message ?? 'Save failed.', 'error');
        }
    } catch (e) {
        Swal.fire('Network Error', 'Please try again.', 'error');
    }
});

// ── Toggle active ────────────────────────────────────────────────────────────
async function toggleActive(configId, btn) {
    try {
        const res  = await fetch(ROUTES.toggleActive(configId), {
            method: 'PATCH',
            headers: { 'X-CSRF-TOKEN': token, 'Content-Type': 'application/json' },
        });
        const json = await res.json();
        if (json.success) { 
            $.notify({message: json.message}, {type: 'success', z_index: 10000});
            loadTable(); 
        }
        else { 
            Swal.fire('Error', json.message, 'error'); 
        }
    } catch (e) { Swal.fire('Error', 'Network error.', 'error'); }
}

// ── Remove config ────────────────────────────────────────────────────────────
async function removeConfig(configId) {
    if (! confirm('Remove this stage SLA configuration? The stage will no longer be monitored.')) return;
    try {
        const res  = await fetch(ROUTES.destroy(configId), {
            method: 'DELETE',
            headers: { 'X-CSRF-TOKEN': token },
        });
        const json = await res.json();
        if (json.success) { 
            $.notify({message: json.message}, {type: 'success', z_index: 10000}); 
            loadTable(); 
        }
        else { 
            Swal.fire('Error', json.message, 'error'); 
        }
    } catch (e) { Swal.fire('Error', 'Network error.', 'error'); }
}

// ── Reset to spec defaults ───────────────────────────────────────────────────
document.getElementById('btn-reset-defaults').addEventListener('click', async () => {
    if (! confirm('Reset ALL stage SLA settings to spec defaults? This will overwrite your custom values.')) return;
    try {
        const res  = await fetch(ROUTES.resetDefaults, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': token },
        });
        const json = await res.json();
        if (json.success) { 
            Swal.fire('Success', json.message, 'success'); 
            loadTable(); 
        }
        else { 
            Swal.fire('Error', json.message, 'error'); 
        }
    } catch (e) { Swal.fire('Error', 'Network error.', 'error'); }
});

// ── Dry-run SLA check via AJAX (artisan) ─────────────────────────────────────
document.getElementById('btn-run-dry').addEventListener('click', async () => {
    $.notify({message: 'Running SLA dry-run check... check server logs.'}, {type: 'info', z_index: 10000});
    try {
        const res  = await fetch('/admin/sla/stage-config/dry-run', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': token },
        });
        const json = await res.json();
        Swal.fire('Dry Run Complete', json.message ?? 'Check server logs for output.', 'info');
    } catch (e) {
        Swal.fire('Warning', 'Dry-run endpoint not available. Run: php artisan sla:process-stage-overdue --dry-run', 'warning');
    }
});

// ── Init ─────────────────────────────────────────────────────────────────────
loadTable();
</script>
@endpush

@endsection
