@extends('layouts.master')

@section('main_content')
    {{-- Page Title / Breadcrumb --}}
    <div class="container-fluid">
        <div class="page-title">
            <div class="row">
                <div class="col-6">
                    <h3>WhatsApp Automation</h3>
                </div>
                <div class="col-6">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}"><i data-feather="home"></i></a></li>
                        <li class="breadcrumb-item active">WhatsApp</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <div class="container-fluid">

        {{-- Flash Messages --}}
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fa fa-check-circle me-2"></i>{{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fa fa-exclamation-circle me-2"></i>{{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        {{-- Quick Action Buttons --}}
        <div class="row mb-3">
            <div class="col-12 d-flex gap-2 flex-wrap">
                <a href="{{ route('admin.whatsapp.messages') }}" class="btn btn-outline-primary btn-sm">
                    <i class="fa fa-history me-1"></i> Message History
                </a>
                <a href="{{ route('admin.whatsapp.analytics') }}" class="btn btn-outline-info btn-sm">
                    <i class="fa fa-line-chart me-1"></i> Analytics
                </a>
                <a href="{{ route('admin.whatsapp.settings') }}" class="btn btn-outline-secondary btn-sm">
                    <i class="fa fa-cog me-1"></i> Settings
                </a>
            </div>
        </div>

        {{-- ── Statistics Cards ── --}}
        <div class="row">
            <div class="col-sm-6 col-xl-3">
                <div class="card o-hidden">
                    <div class="card-body">
                        <div class="media static-top-widget">
                            <div class="align-self-center text-center"><i class="fa fa-envelope fa-2x text-primary"></i></div>
                            <div class="media-body"><span class="m-0">Total Messages</span>
                                <h4 class="mb-0 counter">{{ number_format($stats['total_messages']) }}</h4>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="card o-hidden">
                    <div class="card-body">
                        <div class="media static-top-widget">
                            <div class="align-self-center text-center"><i class="fa fa-calendar-check-o fa-2x text-success"></i></div>
                            <div class="media-body"><span class="m-0">Today</span>
                                <h4 class="mb-0 counter">{{ number_format($stats['messages_today']) }}</h4>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="card o-hidden">
                    <div class="card-body">
                        <div class="media static-top-widget">
                            <div class="align-self-center text-center"><i class="fa fa-calendar fa-2x text-info"></i></div>
                            <div class="media-body"><span class="m-0">This Month</span>
                                <h4 class="mb-0 counter">{{ number_format($stats['messages_this_month']) }}</h4>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="card o-hidden">
                    <div class="card-body">
                        <div class="media static-top-widget">
                            <div class="align-self-center text-center"><i class="fa fa-robot fa-2x text-warning"></i></div>
                            <div class="media-body"><span class="m-0">Active Automations</span>
                                <h4 class="mb-0 counter">{{ $stats['active_automations'] }}/{{ count($automations) }}</h4>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- ── Delivery Status Overview ── --}}
        <div class="row">
            <div class="col-sm-12">
                <div class="card">
                    <div class="card-header pb-0">
                        <h5>Delivery Status Overview</h5>
                    </div>
                    <div class="card-body">
                        @php $total = array_sum($deliveryStats); @endphp
                        <div class="row text-center">
                            <div class="col-6 col-md-3 mb-3">
                                <div class="text-success mb-1"><i class="fa fa-check-circle fa-2x"></i></div>
                                <h4 class="mb-0">{{ $deliveryStats['delivered'] ?? 0 }}</h4>
                                <small class="text-muted">Delivered</small>
                                @if($total > 0)
                                    <div><small class="text-success">{{ number_format((($deliveryStats['delivered'] ?? 0) / $total) * 100, 1) }}%</small></div>
                                @endif
                            </div>
                            <div class="col-6 col-md-3 mb-3">
                                <div class="text-primary mb-1"><i class="fa fa-paper-plane fa-2x"></i></div>
                                <h4 class="mb-0">{{ $deliveryStats['sent'] ?? 0 }}</h4>
                                <small class="text-muted">Sent</small>
                                @if($total > 0)
                                    <div><small class="text-primary">{{ number_format((($deliveryStats['sent'] ?? 0) / $total) * 100, 1) }}%</small></div>
                                @endif
                            </div>
                            <div class="col-6 col-md-3 mb-3">
                                <div class="text-info mb-1"><i class="fa fa-eye fa-2x"></i></div>
                                <h4 class="mb-0">{{ $deliveryStats['read'] ?? 0 }}</h4>
                                <small class="text-muted">Read</small>
                                @if($total > 0)
                                    <div><small class="text-info">{{ number_format((($deliveryStats['read'] ?? 0) / $total) * 100, 1) }}%</small></div>
                                @endif
                            </div>
                            <div class="col-6 col-md-3 mb-3">
                                <div class="text-danger mb-1"><i class="fa fa-times-circle fa-2x"></i></div>
                                <h4 class="mb-0">{{ $deliveryStats['failed'] ?? 0 }}</h4>
                                <small class="text-muted">Failed</small>
                                @if($total > 0)
                                    <div><small class="text-danger">{{ number_format((($deliveryStats['failed'] ?? 0) / $total) * 100, 1) }}%</small></div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- ── Automation Rules ── --}}
        <div class="row">
            <div class="col-sm-12">
                <div class="card">
                    <div class="card-header pb-0">
                        <div class="d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">Automation Rules</h5>
                            <div class="d-flex gap-2 align-items-center">
                                <span class="badge badge-info me-2">{{ count($automations) }} Total</span>
                                <a href="{{ route('admin.whatsapp.automations.create') }}" class="btn btn-primary btn-sm">
                                    <i class="fa fa-plus-circle me-1"></i> Add New Automation
                                </a>
                            </div>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Status</th>
                                        <th>Name</th>
                                        <th>Trigger Event</th>
                                        <th>Template</th>
                                        <th>Image</th>
                                        <th>Msgs Sent</th>
                                        <th>Delay</th>
                                        <th>Conditions</th>
                                        <th class="text-end">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($automations as $automation)
                                        <tr>
                                            <td>
                                                <form action="{{ route('admin.whatsapp.automations.toggle', $automation->id) }}" method="POST" class="d-inline">
                                                    @csrf
                                                    <div class="form-check form-switch">
                                                        <input class="form-check-input" type="checkbox"
                                                               {{ $automation->is_active ? 'checked' : '' }}
                                                               onchange="this.form.submit()">
                                                    </div>
                                                </form>
                                            </td>
                                            <td>
                                                <strong>{{ $automation->name }}</strong>
                                                @if($automation->description)
                                                    <br><small class="text-muted">{{ $automation->description }}</small>
                                                @endif
                                            </td>
                                            <td><span class="badge badge-secondary">{{ $automation->trigger_event }}</span></td>
                                            <td><code class="small">{{ $automation->template_name }}</code></td>

                                            {{-- Image column --}}
                                            <td>
                                                @if($automation->image_path && $automation->gallabox_media_handle)
                                                    <div class="d-flex align-items-center gap-2">
                                                        <img src="{{ asset('storage/' . $automation->image_path) }}"
                                                             alt="Template image"
                                                             title="Image uploaded to Gallabox ✓"
                                                             class="rounded border"
                                                             style="height:38px; width:56px; object-fit:cover; cursor:pointer;"
                                                             onclick="window.open('{{ asset('storage/' . $automation->image_path) }}', '_blank')">
                                                        <span class="badge badge-success" style="font-size:10px;" title="Gallabox mediaHandle: {{ $automation->gallabox_media_handle }}">
                                                            <i class="fa fa-check"></i> Uploaded
                                                        </span>
                                                    </div>
                                                @elseif($automation->image_path)
                                                    {{-- Image stored locally but Gallabox upload pending/failed --}}
                                                    <div class="d-flex align-items-center gap-2">
                                                        <img src="{{ asset('storage/' . $automation->image_path) }}"
                                                             alt="Template image"
                                                             class="rounded border opacity-75"
                                                             style="height:38px; width:56px; object-fit:cover;">
                                                        <span class="badge badge-warning" style="font-size:10px;" title="Image not yet uploaded to Gallabox — re-save to retry">
                                                            <i class="fa fa-exclamation-triangle"></i> No handle
                                                        </span>
                                                    </div>
                                                @else
                                                    <span class="text-muted small" title="No custom image — uses Gallabox template default">
                                                        <i class="fa fa-image text-muted"></i>
                                                        <span class="d-none d-lg-inline">Default</span>
                                                    </span>
                                                @endif
                                            </td>

                                            {{-- Messages Sent column --}}
                                            <td>
                                                @if($automation->messages_sent > 0)
                                                    <span class="badge badge-success" title="Total messages sent via this template">
                                                        <i class="fa fa-paper-plane me-1"></i>{{ number_format($automation->messages_sent) }}
                                                    </span>
                                                @else
                                                    <span class="badge badge-light border text-muted" title="No messages sent yet">
                                                        <i class="fa fa-circle-o me-1"></i>0 sent
                                                    </span>
                                                @endif
                                            </td>

                                            <td>
                                                @if($automation->delay_minutes == 0)
                                                    <span class="badge badge-success">Immediate</span>
                                                @elseif($automation->delay_minutes > 0)
                                                    <span class="badge badge-warning">+{{ $automation->delay_minutes }}m</span>
                                                @else
                                                    <span class="badge badge-info">{{ $automation->delay_minutes }}m</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if($automation->conditions)
                                                    <button type="button" class="btn btn-sm btn-outline-info tc-action" data-action="view" title="View conditions" aria-label="View conditions"
                                                            data-bs-toggle="modal"
                                                            data-bs-target="#conditionsModal{{ $automation->id }}">
                                                        <i class="fa-solid fa-eye" aria-hidden="true"></i>
                                                    </button>
                                                @else
                                                    <span class="text-muted">None</span>
                                                @endif
                                            </td>
                                            <td class="text-end">
                                                <div class="d-flex justify-content-end gap-1">
                                                    <a href="{{ route('admin.whatsapp.automations.edit', $automation->id) }}"
                                                       class="tc-action btn btn-sm btn-outline-primary" title="Edit" aria-label="Edit" data-action="edit"><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i></a>
                                                    <form action="{{ route('admin.whatsapp.automations.destroy', $automation->id) }}" method="POST"
                                                          onsubmit="return confirm('Are you sure you want to delete this automation rule? This cannot be undone.')">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="tc-action btn btn-sm btn-outline-danger" title="Delete" aria-label="Delete" data-action="delete"><i class="fa-solid fa-trash-can" aria-hidden="true"></i></button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>

                                        {{-- Conditions Modal --}}
                                        @if($automation->conditions)
                                            <div class="modal fade" id="conditionsModal{{ $automation->id }}" tabindex="-1">
                                                <div class="modal-dialog">
                                                    <div class="modal-content">
                                                        <div class="modal-header">
                                                            <h5 class="modal-title">Conditions: {{ $automation->name }}</h5>
                                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                        </div>
                                                        <div class="modal-body">
                                                            <pre class="bg-light p-3 rounded"><code>{{ json_encode($automation->conditions, JSON_PRETTY_PRINT) }}</code></pre>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        @endif
                                    @empty
                                        <tr>
                                            <td colspan="9" class="text-center py-4 text-muted">
                                                <i class="fa fa-inbox fa-3x mb-3 d-block"></i>
                                                No automations configured
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- ── WhatsApp Templates (Synced from Gallabox) ── --}}
        <div class="row">
            <div class="col-sm-12">
                <div class="card">
                    <div class="card-header pb-0">
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <div>
                                <h5 class="mb-0">
                                    <i class="fa fa-whatsapp text-success me-2"></i>
                                    WhatsApp Templates
                                    <small class="text-muted fs-6 fw-normal ms-2">(Synced from Gallabox)</small>
                                </h5>
                                <small class="text-muted" id="last-synced-info">Loading sync info...</small>
                            </div>
                            <button class="btn btn-success btn-sm" id="sync-btn" onclick="syncTemplates()">
                                <i class="fa fa-refresh me-1" id="sync-icon"></i> Sync from Gallabox
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        {{-- Filters --}}
                        <div class="row mb-3 g-2">
                            <div class="col-md-4">
                                <input type="text" class="form-control form-control-sm" id="tpl-search"
                                       placeholder="Search template name...">
                            </div>
                            <div class="col-md-3">
                                <select class="form-select form-select-sm" id="tpl-status">
                                    <option value="">All Statuses</option>
                                    <option value="APPROVED">Approved</option>
                                    <option value="PENDING">Pending</option>
                                    <option value="REJECTED">Rejected</option>
                                    <option value="UNKNOWN">Unknown</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <select class="form-select form-select-sm" id="tpl-category">
                                    <option value="">All Categories</option>
                                    <option value="MARKETING">Marketing</option>
                                    <option value="UTILITY">Utility</option>
                                    <option value="AUTHENTICATION">Authentication</option>
                                    <option value="TRANSACTIONAL">Transactional</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <button class="btn btn-sm btn-secondary w-100" id="tpl-reset">
                                    <i class="fa fa-times"></i> Reset
                                </button>
                            </div>
                        </div>

                        {{-- Table --}}
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>#</th>
                                        <th>Template Name</th>
                                        <th>Category</th>
                                        <th>Language</th>
                                        <th>Status</th>
                                        <th>Variables</th>
                                        <th>Last Synced</th>
                                        <th class="text-center">Action</th>
                                    </tr>
                                </thead>
                                <tbody id="tpl-table-body">
                                    <tr>
                                        <td colspan="8" class="text-center py-4">
                                            <span class="spinner-border spinner-border-sm me-2"></span> Loading templates...
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        {{-- Pagination --}}
                        <div class="d-flex justify-content-between align-items-center mt-3">
                            <div id="tpl-pagination-info" class="text-muted small"></div>
                            <nav>
                                <ul class="pagination pagination-sm mb-0" id="tpl-pagination-links"></ul>
                            </nav>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- ── Top Templates (Usage Stats) ── --}}
        @if($templateStats->count() > 0)
            <div class="row">
                <div class="col-sm-12">
                    <div class="card">
                        <div class="card-header pb-0">
                            <h5>Top Templates — Usage (Last 30 Days)</h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>Template Name</th>
                                            <th class="text-end">Messages Sent</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($templateStats as $template)
                                            <tr>
                                                <td><code>{{ $template->template_name }}</code></td>
                                                <td class="text-end">{{ number_format($template->count) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endif

    </div>{{-- /container-fluid --}}

    {{-- ── Template Preview Modal ── --}}
    <div class="modal fade" id="tplPreviewModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fa fa-whatsapp text-success me-2"></i>
                        Template Preview: <span id="preview-name"></span>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <table class="table table-sm table-borderless">
                                <tr><th width="130">Template ID</th><td id="preview-id" class="text-muted"></td></tr>
                                <tr><th>Category</th><td id="preview-category"></td></tr>
                                <tr><th>Language</th><td id="preview-language"></td></tr>
                                <tr><th>Status</th><td id="preview-status"></td></tr>
                                <tr><th>Last Synced</th><td id="preview-synced" class="text-muted"></td></tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            {{-- WhatsApp-style bubble --}}
                            <div style="background:#e5ddd5;border-radius:10px;padding:16px;min-height:120px;">
                                <div style="background:#fff;border-radius:8px;padding:12px;max-width:320px;box-shadow:0 1px 2px rgba(0,0,0,.15);">
                                    <div id="preview-header" class="fw-bold mb-1" style="font-size:.85rem;color:#128C7E;display:none;"></div>
                                    <div id="preview-body" style="font-size:.85rem;white-space:pre-wrap;"></div>
                                    <div id="preview-footer" class="text-muted mt-1" style="font-size:.75rem;display:none;"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div id="preview-buttons-wrap" class="mt-3" style="display:none;">
                        <strong class="small">Buttons:</strong>
                        <div id="preview-buttons" class="d-flex flex-wrap gap-2 mt-1"></div>
                    </div>
                    <div id="preview-vars-wrap" class="mt-3" style="display:none;">
                        <strong class="small">Body Variables:</strong>
                        <div id="preview-vars" class="mt-1"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

@endsection

@push('styles')
<style>
    .form-check-input { cursor: pointer; }
    .table code {
        background-color: #f8f9fa;
        padding: 2px 6px;
        border-radius: 3px;
        font-size: .8rem;
    }
    #sync-btn.loading { pointer-events: none; opacity: .75; }
    .tpl-status-badge { font-size: .75rem; padding: 3px 8px; border-radius: 12px; font-weight: 600; }
    .tpl-status-APPROVED  { background:#d4edda; color:#155724; }
    .tpl-status-PENDING   { background:#fff3cd; color:#856404; }
    .tpl-status-REJECTED  { background:#f8d7da; color:#721c24; }
    .tpl-status-UNKNOWN   { background:#e2e3e5; color:#383d41; }
</style>
@endpush

@push('scripts')
<script>
    $.ajaxSetup({
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        }
    });

    function showNotify(message, type) {
        $.notify({ message: message }, {
            type: type,
            allow_dismiss: true,
            newest_on_top: true,
            placement: { from: 'top', align: 'right' },
            offset: 20,
            spacing: 10,
            z_index: 1031,
            delay: 3500,
            timer: 1000,
            animate: { enter: 'animated fadeInRight', exit: 'animated fadeOutRight' }
        });
    }

    /* ─── Templates Section ─── */
    let tplCurrentPage = 1;

    function loadTemplates() {
        $('#tpl-table-body').html(
            '<tr><td colspan="8" class="text-center py-4"><span class="spinner-border spinner-border-sm me-2"></span> Loading...</td></tr>'
        );

        $.ajax({
            url: '{{ route("admin.whatsapp.templates") }}',
            method: 'GET',
            data: {
                search:   $('#tpl-search').val(),
                status:   $('#tpl-status').val(),
                category: $('#tpl-category').val(),
                page:     tplCurrentPage
            },
            success: function(res) {
                if (res.success) {
                    renderTemplateTable(res.data);
                    renderTemplatePagination(res.pagination);
                    updateLastSynced(res.last_synced);
                }
            },
            error: function() {
                $('#tpl-table-body').html(
                    '<tr><td colspan="8" class="text-center text-danger py-4"><i class="fa fa-exclamation-triangle me-2"></i>Error loading templates</td></tr>'
                );
            }
        });
    }

    function renderTemplateTable(items) {
        if (!items || items.length === 0) {
            $('#tpl-table-body').html(
                '<tr><td colspan="8" class="text-center py-5 text-muted">' +
                '<i class="fa fa-whatsapp fa-3x d-block mb-2 text-success opacity-50"></i>' +
                'No templates found. Click <strong>Sync from Gallabox</strong> to import templates.' +
                '</td></tr>'
            );
            return;
        }

        let html = '';
        items.forEach(function(tpl, idx) {
            const statusClass = 'tpl-status-' + (tpl.status || 'UNKNOWN');
            const statusLabel = tpl.status || 'Unknown';
            const bodyVars = Array.isArray(tpl.body_variables) ? tpl.body_variables : [];
            const varBadges = bodyVars.length
                ? bodyVars.map(v => `<span class="badge badge-light border me-1">${v}</span>`).join('')
                : '<span class="text-muted">—</span>';
            const syncedAt = tpl.last_synced_at
                ? new Date(tpl.last_synced_at).toLocaleString('en-IN', {day:'2-digit',month:'short',year:'numeric',hour:'2-digit',minute:'2-digit'})
                : '—';

            html += `
            <tr>
                <td class="text-muted small">${((tplCurrentPage - 1) * 15) + idx + 1}</td>
                <td>
                    <strong class="d-block">${escHtml(tpl.template_name)}</strong>
                    <small class="text-muted font-monospace">${escHtml(tpl.template_id || '')}</small>
                </td>
                <td><span class="badge badge-secondary">${escHtml(tpl.category || '—')}</span></td>
                <td><span class="badge badge-light border">${escHtml(tpl.language || '—')}</span></td>
                <td><span class="tpl-status-badge ${statusClass}">${statusLabel}</span></td>
                <td>${varBadges}</td>
                <td><small class="text-muted">${syncedAt}</small></td>
                <td class="text-center">
                    <button class="tc-action btn btn-sm btn-outline-info" onclick="previewTemplate(${tpl.id})" title="Preview" aria-label="Preview" data-action="view"><i class="fa-solid fa-eye" aria-hidden="true"></i></button>
                </td>
            </tr>`;
        });

        $('#tpl-table-body').html(html);
    }

    function renderTemplatePagination(pagination) {
        if (!pagination) return;

        $('#tpl-pagination-info').text(
            `Showing page ${pagination.current_page} of ${pagination.last_page} (${pagination.total} templates)`
        );

        let html = '';
        if (pagination.current_page > 1) {
            html += `<li class="page-item"><a class="page-link" href="#" onclick="tplChangePage(${pagination.current_page - 1}); return false;">«</a></li>`;
        }
        for (let i = 1; i <= pagination.last_page; i++) {
            if (i === pagination.current_page) {
                html += `<li class="page-item active"><span class="page-link">${i}</span></li>`;
            } else if (i === 1 || i === pagination.last_page || (i >= pagination.current_page - 2 && i <= pagination.current_page + 2)) {
                html += `<li class="page-item"><a class="page-link" href="#" onclick="tplChangePage(${i}); return false;">${i}</a></li>`;
            } else if (i === pagination.current_page - 3 || i === pagination.current_page + 3) {
                html += `<li class="page-item disabled"><span class="page-link">…</span></li>`;
            }
        }
        if (pagination.current_page < pagination.last_page) {
            html += `<li class="page-item"><a class="page-link" href="#" onclick="tplChangePage(${pagination.current_page + 1}); return false;">»</a></li>`;
        }
        $('#tpl-pagination-links').html(html);
    }

    function tplChangePage(page) {
        tplCurrentPage = page;
        loadTemplates();
    }

    function updateLastSynced(ts) {
        if (ts) {
            const d = new Date(ts);
            $('#last-synced-info').text('Last synced: ' + d.toLocaleString('en-IN', {
                day: '2-digit', month: 'short', year: 'numeric',
                hour: '2-digit', minute: '2-digit'
            }));
        } else {
            $('#last-synced-info').text('Not yet synced from Gallabox');
        }
    }

    /* ─── Sync from Gallabox ─── */
    function syncTemplates() {
        const $btn  = $('#sync-btn');
        const $icon = $('#sync-icon');

        $btn.addClass('loading');
        $icon.addClass('fa-spin');
        $btn.html('<i class="fa fa-refresh fa-spin me-1" id="sync-icon"></i> Syncing...');

        $.ajax({
            url: '{{ route("admin.whatsapp.templates.sync") }}',
            method: 'POST',
            success: function(res) {
                if (res.success) {
                    showNotify(`✅ ${res.message} (${res.count} templates synced)`, 'success');
                    tplCurrentPage = 1;
                    loadTemplates();
                } else {
                    showNotify('⚠️ ' + (res.message || 'Sync failed'), 'warning');
                }
            },
            error: function(xhr) {
                const msg = xhr.responseJSON?.message || 'Sync failed. Check Gallabox configuration.';
                showNotify('❌ ' + msg, 'danger');
            },
            complete: function() {
                $btn.removeClass('loading');
                $btn.html('<i class="fa fa-refresh me-1" id="sync-icon"></i> Sync from Gallabox');
            }
        });
    }

    /* ─── Template Preview ─── */
    let tplCache = {};

    function previewTemplate(id) {
        // Try to find from last loaded data
        $.ajax({
            url: '{{ route("admin.whatsapp.templates") }}',
            method: 'GET',
            data: { search: '', page: tplCurrentPage },
            success: function(res) {
                const tpl = res.data.find(t => t.id == id);
                if (tpl) showPreviewModal(tpl);
            }
        });
    }

    function showPreviewModal(tpl) {
        $('#preview-name').text(tpl.template_name);
        $('#preview-id').text(tpl.template_id || '—');
        $('#preview-language').text(tpl.language || '—');

        const statusClass = 'tpl-status-' + (tpl.status || 'UNKNOWN');
        $('#preview-status').html(`<span class="tpl-status-badge ${statusClass}">${tpl.status || 'Unknown'}</span>`);

        const cat = tpl.category || '—';
        $('#preview-category').html(`<span class="badge badge-secondary">${escHtml(cat)}</span>`);

        const syncedAt = tpl.last_synced_at
            ? new Date(tpl.last_synced_at).toLocaleString('en-IN')
            : '—';
        $('#preview-synced').text(syncedAt);

        // Bubble preview
        if (tpl.header) {
            $('#preview-header').text(tpl.header).show();
        } else {
            $('#preview-header').hide();
        }
        $('#preview-body').text(tpl.body || '(No body text)');
        if (tpl.footer) {
            $('#preview-footer').text(tpl.footer).show();
        } else {
            $('#preview-footer').hide();
        }

        // Buttons
        const buttons = Array.isArray(tpl.buttons) ? tpl.buttons : [];
        if (buttons.length) {
            let btnHtml = '';
            buttons.forEach(function(b) {
                btnHtml += `<span class="badge badge-outline-primary border border-primary text-primary px-3 py-2">${escHtml(b.text || b.type || 'Button')}</span>`;
            });
            $('#preview-buttons').html(btnHtml);
            $('#preview-buttons-wrap').show();
        } else {
            $('#preview-buttons-wrap').hide();
        }

        // Variables
        const vars = Array.isArray(tpl.body_variables) ? tpl.body_variables : [];
        if (vars.length) {
            $('#preview-vars').html(vars.map(v => `<span class="badge badge-light border me-1 mb-1">${escHtml(v)}</span>`).join(''));
            $('#preview-vars-wrap').show();
        } else {
            $('#preview-vars-wrap').hide();
        }

        var modal = new bootstrap.Modal(document.getElementById('tplPreviewModal'));
        modal.show();
    }

    /* ─── Helpers ─── */
    function escHtml(str) {
        if (!str) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function debounce(func, wait) {
        let timeout;
        return function(...args) {
            clearTimeout(timeout);
            timeout = setTimeout(() => func(...args), wait);
        };
    }

    /* ─── Init ─── */
    $(document).ready(function() {
        loadTemplates();

        $('#tpl-search').on('keyup', debounce(function() {
            tplCurrentPage = 1;
            loadTemplates();
        }, 500));

        $('#tpl-status, #tpl-category').on('change', function() {
            tplCurrentPage = 1;
            loadTemplates();
        });

        $('#tpl-reset').on('click', function() {
            $('#tpl-search').val('');
            $('#tpl-status').val('');
            $('#tpl-category').val('');
            tplCurrentPage = 1;
            loadTemplates();
        });
    });
</script>
@endpush
