@extends('layouts.master')

@section('main_content')
    <div id="leads-header">
        <div class="container-fluid">
            <div class="page-title">
                <div class="row">
                    <div class="col-6">
                        <h3>Lead Management</h3>
                    </div>
                    <div class="col-6">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}"><i
                                        data-feather="home"></i></a>
                            </li>
                            <li class="breadcrumb-item active">Leads</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @push('styles')
        <style>
            .select2-container--default .select2-selection--multiple {
                border: 1px solid #ced4da !important;
                border-radius: 4px !important;
                min-height: 38px !important;
                background-color: #fff !important;
                padding: 1px 5px !important;
                display: flex !important;
                flex-wrap: wrap !important;
                align-items: center !important;
            }

            .select2-container--default.select2-container--focus .select2-selection--multiple {
                border-color: #7366ff !important;
                outline: 0 !important;
                box-shadow: 0 0 0 0.2rem rgba(115, 102, 255, 0.1) !important;
            }

            .select2-container--default .select2-selection--multiple .select2-selection__rendered {
                padding: 0 !important;
                margin: 0 !important;
                width: 100% !important;
                display: flex !important;
                flex-wrap: wrap !important;
                align-items: center !important;
                gap: 5px !important;
                list-style: none !important;
            }

            .select2-container--default .select2-selection--multiple .select2-selection__choice {
                background-color: #7366ff !important;
                border: none !important;
                color: #ffffff !important;
                padding: 2px 10px !important;
                margin: 0 !important;
                border-radius: 4px !important;
                font-size: 13px !important;
                display: flex !important;
                align-items: center !important;
                height: 26px !important;
                line-height: 1 !important;
            }

            .select2-container--default .select2-selection--multiple .select2-selection__choice__display {
                color: #ffffff !important;
                padding-left: 2px !important;
            }

            .select2-container--default .select2-selection--multiple .select2-selection__choice__remove {
                color: rgba(255, 255, 255, 0.8) !important;
                position: relative !important;
                border: none !important;
                margin-right: 5px !important;
                padding: 0 !important;
            }

            .select2-container--default .select2-selection--multiple .select2-selection__choice__remove:hover {
                color: #ffffff !important;
                background: transparent !important;
            }

            .select2-container--default .select2-selection--multiple .select2-search--inline {
                margin: 0 !important;
                flex-grow: 1 !important;
            }

            .select2-container--default .select2-selection--multiple .select2-search--inline .select2-search__field {
                margin: 0 !important;
                height: 30px !important;
                font-family: inherit !important;
                font-size: 13px !important;
                background: transparent !important;
            }

            .select2-container--default .select2-selection--multiple .select2-selection__placeholder {
                color: #adb5bd !important;
                margin: 0 !important;
                line-height: 36px !important;
            }
        </style>
    @endpush

    <!-- Container-fluid starts-->
    <!-- Leads List View -->
    <div id="leads-list-view">
        <div class="row">
            <div class="col-sm-12">
                <div class="card">
                    <div class="card-header pb-0">
                        <div class="d-flex justify-content-between align-items-center">
                            <h5 class="mb-0 d-flex align-items-center gap-2">
                                All Leads
                                <span id="selected-count" class="badge badge-primary" style="display: none;">0
                                    selected</span>
                                <span id="active-filter-badge" class="badge badge-soft-info d-none">
                                    <i class="fa fa-filter me-1"></i><span id="active-filter-name"></span>
                                    <a href="#" id="clear-saved-filter" class="text-danger ms-1" title="Clear Filter"><i
                                            class="fa fa-times"></i></a>
                                </span>
                            </h5>
                            <div class="d-flex gap-2 flex-wrap">
                                <button class="btn btn-outline-secondary btn-sm" id="lead-filters-toggle-btn"
                                    title="Saved Lead Filters" data-custom-toggle="true">
                                    <i class="fa fa-filter"></i> Lead Filters
                                </button>
                                <button class="btn btn-warning btn-sm" id="bulk-reassign-btn" style="display: none;">
                                    <i class="fa fa-exchange"></i> Bulk Reassign
                                </button>
                                <button class="btn btn-info btn-sm text-white" id="bulk-assign-product-btn"
                                    style="display: none;">
                                    <i class="fa fa-tag"></i> Assign Product
                                </button>
                                <button class="btn btn-danger btn-sm" id="bulk-delete-btn" style="display: none;">
                                    <i class="fa fa-trash"></i> Bulk Delete
                                </button>
                                <button class="btn btn-success btn-sm" id="import-lead-btn">
                                    <i class="fa fa-upload"></i> Bulk Upload
                                </button>
                                <button class="btn btn-info btn-sm text-white" id="export-excel-btn"
                                    onclick="exportLeadsExcel()">
                                    <i class="fa fa-file-excel-o"></i> Export Excel
                                </button>
                                @can('leads.create')
                                <button class="btn btn-primary btn-sm" id="create-lead-btn">
                                    <i class="fa fa-plus"></i> Add New Lead
                                </button>
                                @endcan
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        <!-- Filters -->
                        <div class="row mb-3 g-2" id="leads-filter-bar">
                            <div class="col-12 col-md-6 col-lg-3">
                                <select class="select2-multi" id="filter-stage" multiple="multiple"
                                    data-placeholder="Stages">
                                    @foreach($statuses as $status)
                                        <option value="{{ $status->id }}">{{ $status->name }}</option>
                                        @if(isset($status->children) && $status->children->count() > 0)
                                            @foreach($status->children as $child)
                                                <option value="{{ $child->id }}">&nbsp;&nbsp;&nbsp;&nbsp;&mdash; {{ $child->name }}</option>
                                            @endforeach
                                        @endif
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12 col-md-6 col-lg-3">
                                <select class="select2-multi" id="filter-source" multiple="multiple"
                                    data-placeholder="Sources">
                                    <option value="facebook">Facebook</option>
                                    <option value="instagram">Instagram</option>
                                    <option value="google">Google</option>
                                    <option value="whatsapp">WhatsApp</option>
                                    <option value="landing_page">Landing Page</option>
                                    <option value="manual">Manual</option>
                                </select>
                            </div>
                            <div class="col-12 col-md-6 col-lg-3">
                                <select class="select2-multi" id="filter-product" multiple="multiple"
                                    data-placeholder="Products">
                                    <option value="null">No Product</option>
                                    @foreach($products as $product)
                                        <option value="{{ $product->id }}">{{ $product->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12 col-md-6 col-lg-3">
                                <select class="select2-multi" id="filter-assigned" multiple="multiple"
                                    data-placeholder="Users">
                                    <!-- Will be populated via AJAX -->
                                </select>
                            </div>
                            
                            <!-- Date From -->
                            <div class="col-12 col-md-4 col-lg-3">
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text"><i class="fa fa-calendar"></i></span>
                                    <input type="date" class="form-control" id="filter-date-from" title="From Date"
                                        placeholder="From">
                                </div>
                            </div>
                            <!-- Date To -->
                            <div class="col-12 col-md-4 col-lg-3">
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text"><i class="fa fa-calendar-check-o"></i></span>
                                    <input type="date" class="form-control" id="filter-date-to" title="To Date"
                                        placeholder="To">
                                </div>
                            </div>
                            <!-- Search -->
                            <div class="col-12 col-md-4 col-lg-4">
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text"><i class="fa fa-search"></i></span>
                                    <input type="text" class="form-control" id="search-input" placeholder="Search by name, phone, etc...">
                                </div>
                            </div>
                            <div class="col-12 col-md-12 col-lg-2 text-end mt-2 mt-lg-0">
                                <button class="btn btn-sm btn-secondary w-100" id="reset-filters" title="Reset Filters">
                                    <i class="fa fa-refresh"></i> Reset
                                </button>
                            </div>
                        </div>

                        <!-- Leads Table -->
                        <div class="table-responsive">
                            <table class="table table-hover" id="leads-table">
                                <thead>
                                    <tr>
                                        <th width="30">
                                            <input type="checkbox" id="select-all-leads" title="Select All">
                                        </th>
                                        <th>S.No.</th>
                                        <th>Name</th>
                                        <th>Phone</th>
                                        <th>Re-entries</th>
                                        <th>Source</th>
                                        <th>Product</th>
                                        <th>Stage</th>
                                        <th>TFC</th>
                                        <th>Assigned To</th>
                                        <th>Created</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="leads-tbody">
                                    <tr>
                                        <td colspan="12" class="text-center py-4">
                                            <span class="spinner-border"></span> Loading...
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <!-- Pagination -->
                        <div class="d-flex justify-content-between align-items-center mt-3">
                            <div id="pagination-info"></div>
                            <nav>
                                <ul class="pagination pagination-sm" id="pagination-links"></ul>
                            </nav>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Container-fluid Ends-->

    <!-- Lead Detail View (Hidden by default) -->
    <div id="leads-detail-view" style="display: none; min-height: 400px;">
        <div class="row">
            <div class="col-sm-12 text-center py-5" id="lead-detail-loader">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
                <p class="mt-2">Loading lead details...</p>
            </div>
            <div id="lead-detail-content-area" class="col-sm-12"></div>
        </div>
    </div>

    @push('scripts')
        <script src="{{ asset('assets/js/lead-management.js') }}"></script>
        <script src="{{ asset('assets/js/lead-block-report.js') }}"></script>
        <script src="{{ asset('assets/js/bulk-lead-operations.js') }}"></script>

        <script>
            // Permission flags (server-side → JS)
            window.LeadPermissions = {
                canCreate: {{ auth()->user()->can('leads.create') ? 'true' : 'false' }},
                canEdit:   {{ auth()->user()->can('leads.edit')   ? 'true' : 'false' }},
                canDelete: {{ auth()->user()->can('leads.delete') ? 'true' : 'false' }},
            };
        </script>

        <script>
            /* =========================================================
               PANEL QUERY BUILDER (embedded inside Lead Filters panel)
               ========================================================= */
            (function () {
                'use strict';

                let PQB_FIELDS = [];
                let PQB_RULES = [];
                let PQB_COND = 'AND';
                let pqbCounter = 0;
                let pqbActive = false;   // true when results are driven by QB

                // Operator definitions (mirrors server-side)
                const OPERATORS = {
                    text: [{ v: 'contains', l: 'Contains' }, { v: 'not_contains', l: 'Not Contains' }, { v: 'equal', l: 'Equal' }, { v: 'not_equal', l: 'Not Equal' }, { v: 'starts_with', l: 'Starts With' }, { v: 'is_empty', l: 'Is Empty' }, { v: 'is_not_empty', l: 'Is Not Empty' }],
                    number: [{ v: 'equal', l: 'Equal' }, { v: 'not_equal', l: 'Not Equal' }, { v: 'greater', l: '> Greater' }, { v: 'less', l: '< Less' }, { v: 'between', l: 'Between' }, { v: 'is_empty', l: 'Is Empty' }],
                    date: [{ v: 'equal', l: 'On' }, { v: 'greater', l: 'After' }, { v: 'less', l: 'Before' }, { v: 'between', l: 'Between' }, { v: 'is_empty', l: 'Is Empty' }],
                    select: [{ v: 'in', l: 'Is Any Of' }, { v: 'not_in', l: 'Is None Of' }, { v: 'equal', l: 'Equal' }, { v: 'not_equal', l: 'Not Equal' }],
                    boolean: [{ v: 'equal', l: 'Is' }],
                };

                // ── Load field schema once ──────────────────────────────
                function loadSchema() {
                    if (PQB_FIELDS.length) return;
                    $.get('{{ route("admin.leads.query-builder.schema") }}', function (res) {
                        if (res.success) PQB_FIELDS = res.fields;
                    });
                }

                // ── Condition toggle ────────────────────────────────────
                $(document).on('click', '#pqb-btn-and, #pqb-btn-or', function () {
                    PQB_COND = $(this).data('value');
                    $('#pqb-btn-and,#pqb-btn-or').removeClass('active btn-primary').addClass('btn-outline-primary');
                    $(this).removeClass('btn-outline-primary').addClass('btn-primary active');
                    // Update condition badges
                    $('#pqb-rules-container .pqb-rule').each(function (i) {
                        if (i > 0) $(this).find('.pqb-condition-badge').text(PQB_COND);
                    });
                });

                // ── Add Rule ────────────────────────────────────────────
                $(document).on('click', '#pqb-add-rule', function () {
                    if (!PQB_FIELDS.length) { loadSchema(); setTimeout(() => $('#pqb-add-rule').click(), 600); return; }
                    addPqbRule();
                });

                function addPqbRule() {
                    pqbCounter++;
                    const id = 'pqb-' + pqbCounter;
                    const rule = { id, field: '', operator: '', value: null };
                    PQB_RULES.push(rule);

                    const tmpl = document.getElementById('pqb-rule-template');
                    const clone = tmpl.content.cloneNode(true);
                    const $rule = $(clone.querySelector('.pqb-rule'));
                    $rule.attr('data-pqb-id', id);

                    // Add condition badge between rules
                    if (PQB_RULES.length > 1) {
                        $('#pqb-rules-container').append(
                            `<div class="text-center mb-1"><span class="badge badge-primary pqb-condition-badge" style="font-size:9px;padding:2px 8px;">${PQB_COND}</span></div>`
                        );
                    }

                    // Populate field options
                    const $fsel = $rule.find('.pqb-field');
                    PQB_FIELDS.forEach(f => $fsel.append(`<option value="${f.field}" data-type="${f.type}">${f.label}</option>`));

                    // Bind field change
                    $rule.find('.pqb-field').on('change', function () {
                        const fieldKey = $(this).val();
                        const fieldDef = PQB_FIELDS.find(f => f.field === fieldKey);
                        const rObj = PQB_RULES.find(r => r.id === id);
                        if (rObj) { rObj.field = fieldKey; rObj.operator = ''; rObj.value = null; }

                        const $op = $rule.find('.pqb-operator');
                        $op.empty().append('<option value="">— Operator —</option>');
                        if (fieldDef) {
                            (OPERATORS[fieldDef.type] || OPERATORS.text).forEach(o => $op.append(`<option value="${o.v}">${o.l}</option>`));
                        }
                        $op.prop('disabled', !fieldDef);
                        buildPqbValue($rule, null, '', id);
                    });

                    // Bind operator change
                    $rule.find('.pqb-operator').on('change', function () {
                        const op = $(this).val();
                        const rObj = PQB_RULES.find(r => r.id === id);
                        const fieldDef = PQB_FIELDS.find(f => f.field === (rObj?.field || ''));
                        if (rObj) { rObj.operator = op; rObj.value = null; }
                        buildPqbValue($rule, fieldDef, op, id);
                    });

                    // Bind delete
                    $rule.find('.pqb-del').on('click', function () { removePqbRule(id); });

                    $('#pqb-empty-msg').hide();
                    $('#pqb-rules-container').append($rule);
                }

                function buildPqbValue($rule, fieldDef, operator, ruleId) {
                    const $wrap = $rule.find('.pqb-value-wrap');
                    $wrap.find('select').each(function () { try { $(this).select2('destroy'); } catch (e) { } });
                    $wrap.html('');

                    if (!fieldDef || !operator || operator === 'is_empty' || operator === 'is_not_empty') {
                        $wrap.html('<input type="text" class="form-control form-control-sm" placeholder="No value needed" disabled>');
                        return;
                    }

                    function updateVal(val) {
                        const r = PQB_RULES.find(x => x.id === ruleId);
                        if (r) r.value = val;
                    }

                    if (fieldDef.type === 'select') {
                        const multi = (operator === 'in' || operator === 'not_in');
                        const $sel = $(`<select class="form-control form-control-sm" ${multi ? 'multiple' : ''}><option value="">— Choose —</option></select>`);
                        fieldDef.options.forEach(o => $sel.append(`<option value="${o.value}">${o.label}</option>`));
                        $wrap.append($sel);
                        $sel.select2({ placeholder: multi ? 'Select options...' : 'Select...', width: '100%', allowClear: true, dropdownParent: $('#customLeadFiltersPanel') });
                        $sel.on('change', function () { updateVal($(this).val()); });

                    } else if (fieldDef.type === 'boolean') {
                        const $sel = $('<select class="form-control form-control-sm"><option value="1">Yes</option><option value="0">No</option></select>');
                        $wrap.append($sel);
                        $sel.select2({ width: '100%', dropdownParent: $('#customLeadFiltersPanel') });
                        $sel.on('change', function () { updateVal($(this).val()); });
                        updateVal('1');

                    } else if (fieldDef.type === 'date' && operator === 'between') {
                        $wrap.html('<div class="d-flex gap-1"><input type="date" class="form-control form-control-sm pqb-d1"><input type="date" class="form-control form-control-sm pqb-d2"></div>');
                        $wrap.find('.pqb-d1, .pqb-d2').on('change', function () {
                            updateVal([$wrap.find('.pqb-d1').val(), $wrap.find('.pqb-d2').val()]);
                        });

                    } else if (fieldDef.type === 'number' && operator === 'between') {
                        $wrap.html('<div class="d-flex gap-1"><input type="number" class="form-control form-control-sm pqb-n1" placeholder="Min"><input type="number" class="form-control form-control-sm pqb-n2" placeholder="Max"></div>');
                        $wrap.find('.pqb-n1, .pqb-n2').on('input', function () {
                            updateVal([$wrap.find('.pqb-n1').val(), $wrap.find('.pqb-n2').val()]);
                        });

                    } else {
                        const inputType = fieldDef.type === 'date' ? 'date' : fieldDef.type === 'number' ? 'number' : 'text';
                        const $inp = $(`<input type="${inputType}" class="form-control form-control-sm" placeholder="Value...">`);
                        $wrap.append($inp);
                        $inp.on('input change', function () { updateVal($(this).val()); });
                    }
                }

                function removePqbRule(id) {
                    PQB_RULES = PQB_RULES.filter(r => r.id !== id);
                    $(`.pqb-rule[data-pqb-id="${id}"]`).prev('.text-center').remove();
                    $(`.pqb-rule[data-pqb-id="${id}"]`).remove();
                    if (PQB_RULES.length === 0) $('#pqb-empty-msg').show();
                }

                // ── Clear all ───────────────────────────────────────────
                $(document).on('click', '#pqb-clear', function () {
                    PQB_RULES = [];
                    $('#pqb-rules-container').html('<div class="text-center text-muted py-4" id="pqb-empty-msg" style="font-size:13px;"><i class="fa fa-plus-circle fa-2x mb-2 d-block text-muted"></i>Add a rule to get started</div>');
                    if (pqbActive) {
                        pqbActive = false;
                        window.currentPage = 1;
                        window.loadLeadsNow();   // revert to normal leads
                    }
                });

                // ── Apply to Leads ──────────────────────────────────────
                $(document).on('click', '#pqb-apply', function () {
                    const incomplete = PQB_RULES.filter(r => !r.field || !r.operator);
                    if (incomplete.length) { Swal.fire('Incomplete', 'Please fill in all fields and operators.', 'warning'); return; }
                    if (!PQB_RULES.length) { Swal.fire('No Rules', 'Add at least one rule first.', 'info'); return; }

                    pqbActive = true;
                    window.currentPage = 1;
                    runPqbQuery(1);

                    // Close panel
                    $('#customLeadFiltersPanel').removeClass('open');
                    $('#lead-filters-backdrop').removeClass('show');
                    $('body').css('overflow', '');

                    // Show badge
                    $('#active-filter-badge').removeClass('d-none');
                    $('#active-filter-name').text('Query Builder (' + PQB_RULES.length + ' rules)');
                    $('#lead-filters-toggle-btn').addClass('filter-active');
                });

                function runPqbQuery(page) {
                    const payload = { condition: PQB_COND, rules: PQB_RULES, page: page, per_page: 25 };

                    $('#leads-tbody').html('<tr><td colspan="12" class="text-center py-4"><span class="spinner-border spinner-border-sm text-primary"></span> Running query...</td></tr>');

                    $.ajax({
                        url: '{{ route("admin.leads.query-builder.execute") }}',
                        method: 'POST',
                        data: JSON.stringify(payload),
                        contentType: 'application/json',
                        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                        success: function (res) {
                            if (!res.success) return;
                            renderPqbResults(res);
                            // Update pagination info
                            const pg = res.pagination;
                            $('#pagination-info').text(`Showing ${pg.current_page} of ${pg.last_page} pages (${pg.total} total)`);
                            let pHtml = '';
                            if (pg.current_page > 1) pHtml += `<li class="page-item"><a class="page-link" href="#" onclick="pqbPage(${pg.current_page - 1});return false;">Previous</a></li>`;
                            for (let i = Math.max(1, pg.current_page - 2); i <= Math.min(pg.last_page, pg.current_page + 2); i++) {
                                pHtml += i === pg.current_page
                                    ? `<li class="page-item active"><span class="page-link">${i}</span></li>`
                                    : `<li class="page-item"><a class="page-link" href="#" onclick="pqbPage(${i});return false;">${i}</a></li>`;
                            }
                            if (pg.current_page < pg.last_page) pHtml += `<li class="page-item"><a class="page-link" href="#" onclick="pqbPage(${pg.current_page + 1});return false;">Next</a></li>`;
                            $('#pagination-links').html(pHtml);
                        },
                        error: function () {
                            $('#leads-tbody').html('<tr><td colspan="12" class="text-center text-danger py-4">Query failed. Please try again.</td></tr>');
                        }
                    });
                }

                function renderPqbResults(res) {
                    const leads = res.data;
                    const offset = (res.pagination.current_page - 1) * res.pagination.per_page;
                    if (!leads || !leads.length) {
                        $('#leads-tbody').html('<tr><td colspan="12" class="text-center py-4">No leads match your query.</td></tr>');
                        return;
                    }
                    let html = '';
                    leads.forEach(function (lead, i) {
                        html += `<tr>
                                        <td><input type="checkbox" class="lead-checkbox" data-lead-id="${lead.id}"></td>
                                        <td>${offset + i + 1}</td>
                                        <td>
                                            <a href="javascript:void(0)" onclick="viewLead(${lead.id})"><strong>${lead.full_name || ''}</strong></a>
                                            <div class="mt-1 small">
                                                <span class="text-success" title="Incoming Calls"><i class="fa fa-phone-square"></i> ${lead.incoming_count || 0}</span>
                                                <span class="text-primary ms-2" title="Outgoing Calls"><i class="fa fa-external-link"></i> ${lead.outgoing_count || 0}</span>
                                            </div>
                                            ${lead.last_call_at ? `
                                                <div class="mt-1 d-flex flex-column gap-1" style="font-size: 10.5px; opacity: 0.85; line-height: 1.2;">
                                                    <span class="text-muted">
                                                        <i class="fa fa-history me-1"></i>Last Call: <strong>${lead.last_call_at}</strong>
                                                    </span>
                                                    ${lead.last_call_note ? `
                                                        <span class="text-dark bg-light px-1 py-1 rounded" style="border-left: 2px solid #51bb25; max-width: 180px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="${lead.last_call_note}">
                                                            <i class="fa fa-quote-left me-1 text-success"></i>${lead.last_call_note}
                                                        </span>
                                                    ` : ''}
                                                </div>
                                            ` : '<div class="mt-1 text-muted small"><i class="fa fa-phone-slash me-1"></i>No calls yet</div>'}
                                        </td>
                                        <td>${lead.phone || ''}</td>
                                        <td>${lead.reentry_count || 0}</td>
                                        <td><span class="badge badge-light-primary">${lead.source_platform || ''}</span></td>
                                        <td>${lead.product || 'N/A'}</td>
                                        <td>
                                            <span class="badge badge-${(window.getStageColor ? window.getStageColor(lead.status || lead.lead_stage) : 'secondary')}">${lead.status || lead.lead_stage || ''}</span>
                                            ${lead.sub_status ? `<div class="mt-1"><span class="badge badge-light-dark" style="font-size: 10.5px;"><i class="fa fa-angle-right me-1 text-muted"></i>${lead.sub_status}</span></div>` : ''}
                                        </td>
                                        <td>
                                            ${lead.first_call_time ? `<small class="d-block text-muted mb-1">${lead.first_call_time}</small>` : ''}
                                            ${lead.first_call_diff ? `<span class="badge badge-light-dark"><i class="fa fa-clock-o me-1"></i>${lead.first_call_diff}</span>` : '<span class="text-muted small">Not called</span>'}
                                            ${lead.is_proper ? '<div class="mt-1"><span class="badge badge-success"><i class="fa fa-check-circle me-1"></i>Proper</span></div>' : ''}
                                        </td>
                                        <td>${lead.assigned_to || 'Unassigned'}</td>
                                        <td><small>${lead.created_at || ''}</small></td>
                                        <td>
                                                 <div class="btn-group btn-group-sm">
                                                 <button class="tc-action btn btn-info btn-sm" onclick="viewLead(${lead.id})" title="View" aria-label="View" data-action="view"><i class="fa-solid fa-eye" aria-hidden="true"></i></button>
                                                 ${(window.LeadPermissions && window.LeadPermissions.canEdit) ? `<button class="tc-action btn btn-warning btn-sm" onclick="editLead(${lead.id})" title="Edit" aria-label="Edit" data-action="edit"><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i></button>` : ''}
                                                 ${(window.LeadPermissions && window.LeadPermissions.canDelete) ? `<button type="button" class="tc-action" onclick="deleteLead(${lead.id})" title="Delete lead" aria-label="Delete lead" data-action="delete"><i class="fa-solid fa-trash-can" aria-hidden="true"></i></button>` : ''}
                                             </div>
                                         </td>
                                    </tr>`;
                    });
                    $('#leads-tbody').html(html);
                }

                // Expose for pagination clicks
                window.pqbPage = function (p) { window.currentPage = p; runPqbQuery(p); };

                // Intercept loadLeadsNow when QB is active
                const _origLoad = window.loadLeadsNow;
                window.loadLeadsNow = function () {
                    if (pqbActive) {
                        runPqbQuery(window.currentPage || 1);
                    } else {
                        _origLoad && _origLoad();
                    }
                };

                // Clear QB when reset-filters is clicked
                $(document).on('click', '#reset-filters', function () {
                    pqbActive = false;
                    PQB_RULES = [];
                    $('#pqb-rules-container').html('<div class="text-center text-muted py-4" id="pqb-empty-msg" style="font-size:13px;"><i class="fa fa-plus-circle fa-2x mb-2 d-block text-muted"></i>Add a rule to get started</div>');
                });

                // Load schema when QB tab is first opened
                $(document).on('shown.bs.tab', '#tab-qb', function () { loadSchema(); });

                // Preload schema when panel opens
                $(document).on('click', '#lead-filters-toggle-btn', function () { loadSchema(); });

            })();
        </script>
        <style>
            .saved-filter-item {
                cursor: pointer;
                transition: background 0.18s;
            }

            .saved-filter-item:hover {
                background: #f4f7ff;
            }

            .saved-filter-item.active-filter {
                background: #eef2ff;
                border-left: 3px solid #667eea !important;
            }

            .saved-filter-item.active-filter .filter-icon-wrap {
                box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.25);
            }

            #saved-filters-toggle-btn.filter-active {
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                border-color: transparent;
                color: #fff;
            }

            .badge-soft-info {
                background: #e8f4ff;
                color: #1a73e8;
                border: 1px solid #bee3f8;
                padding: 4px 10px;
                border-radius: 20px;
                font-weight: 500;
                font-size: 0.8rem;
            }

            /* Custom Side Panel - Absolute Fix */
            #customLeadFiltersPanel {
                position: fixed !important;
                top: 0 !important;
                right: -400px !important;
                width: 380px !important;
                height: 100vh !important;
                background: #ffffff !important;
                z-index: 100000 !important;
                /* Higher than theme components */
                transition: right 0.3s cubic-bezier(0.4, 0, 0.2, 1) !important;
                box-shadow: -10px 0 30px rgba(0, 0, 0, 0.15) !important;
                display: flex !important;
                flex-direction: column !important;
                visibility: visible !important;
                margin: 0 !important;
                padding: 0 !important;
                border-left: 1px solid rgba(0, 0, 0, 0.1) !important;
            }

            #customLeadFiltersPanel.open {
                right: 0 !important;
            }

            #lead-filters-backdrop {
                position: fixed !important;
                top: 0 !important;
                left: 0 !important;
                width: 100vw !important;
                height: 100vh !important;
                background: rgba(0, 0, 0, 0.4) !important;
                backdrop-filter: blur(2px) !important;
                z-index: 99999 !important;
                display: none;
            }

            #lead-filters-backdrop.show {
                display: block !important;
            }

            .panel-header {
                padding: 1.5rem;
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                color: white;
                height: 80px;
                display: flex;
                align-items: center;
                justify-content: space-between;
                flex-shrink: 0;
            }

            .panel-body {
                flex: 1;
                overflow-y: auto;
                padding: 0;
            }
        </style>
        <script>
            $(document).ready(function () {
                const $panel = $('#customLeadFiltersPanel');
                const $backdrop = $('#lead-filters-backdrop');

                $('#lead-filters-toggle-btn').on('click', function (e) {
                    e.preventDefault();
                    $panel.addClass('open');
                    $backdrop.addClass('show');
                    $('body').css('overflow', 'hidden');
                    console.log('Panel Opened');
                });

                function closePanel() {
                    $panel.removeClass('open');
                    $backdrop.removeClass('show');
                    $('body').css('overflow', '');
                }

                $backdrop.on('click', closePanel);
                $(document).on('click', '.close-panel-btn', function (e) {
                    e.preventDefault();
                    closePanel();
                });

                // Close on escape
                $(document).on('keydown', function (e) {
                    if (e.key === "Escape") closePanel();
                });

                // For AJAX operations inside the panel
                $(document).on('leads_filtered', closePanel);
            });

            (function () {
                'use strict';

                // Persistent state on window to survive any potential script re-evaluations
                window.leadsState = window.leadsState || {
                    initialized: false,
                    activeFilterIds: [],
                    activeFilterNames: [],
                    isLoading: false
                };

                // Expose on window so external JS files can call loadLeadsNow()
                window.currentPage = 1;
                let currentFilters = {};

                function initializeLeads() {
                    if (window.leadsState.initialized) {
                        console.log('Leads already initialized, skipping...');
                        return;
                    }
                    window.leadsState.initialized = true;

                    console.log('=== INITIALIZING LEADS PAGE ===');

                    if (typeof jQuery === 'undefined') {
                        console.error('jQuery not loaded!');
                        setTimeout(function () { window.leadsState.initialized = false; initializeLeads(); }, 100);
                        return;
                    }

                    // Initialize Multi-select Select2
                    jQuery('.select2-multi').each(function () {
                        const $this = jQuery(this);
                        $this.select2({
                            closeOnSelect: false,
                            placeholder: $this.data('placeholder'),
                            allowClear: true,
                            width: '100%'
                        });
                    });

                    // Load users FIRST before attaching listeners
                    if (typeof loadUsers === 'function') {
                        loadUsers();
                    }

                    // Pre-fill filters from URL params (e.g. from dashboard card clicks)
                    const urlParams = new URL(window.location.href).searchParams;

                    ['stage', 'source', 'product_id', 'assigned_to'].forEach(param => {
                        let values = urlParams.getAll(param + '[]');
                        if (values.length === 0) values = urlParams.getAll(param);
                        if (values.length > 0) {
                            const selector = (param === 'product_id') ? '#filter-product' : (param === 'assigned_to' ? '#filter-assigned' : '#filter-' + param);
                            jQuery(selector).val(values).trigger('change.select2');
                        }
                    });

                    const paramDateFrom = urlParams.get('date_from');
                    const paramDateTo = urlParams.get('date_to');
                    if (paramDateFrom) jQuery('#filter-date-from').val(paramDateFrom);
                    if (paramDateTo) jQuery('#filter-date-to').val(paramDateTo);

                    if (urlParams.get('openModal') === 'create') {
                        setTimeout(function () {
                            jQuery('#create-lead-btn').click();
                        }, 500);
                        // Clean up URL without reload
                        const newUrl = window.location.protocol + "//" + window.location.host + window.location.pathname;
                        window.history.replaceState({ path: newUrl }, '', newUrl);
                    }

                    window.loadLeadsNow();

                    // --- Inline filter controls ---
                    jQuery('#filter-stage, #filter-source, #filter-product, #filter-assigned').off('change').on('change', function () {
                        console.log('Filter change triggered by:', this.id);
                        window.currentPage = 1;
                        window.loadLeadsNow();
                    });

                    // Date filter change listeners
                    jQuery('#filter-date-from, #filter-date-to').off('change').on('change', function () {
                        window.currentPage = 1;
                        window.loadLeadsNow();
                    });

                    let debounceTimer;
                    jQuery('#search-input').off('keyup').on('keyup', function () {
                        clearTimeout(debounceTimer);
                        debounceTimer = setTimeout(function () {
                            window.currentPage = 1;
                            window.loadLeadsNow();
                        }, 500);
                    });

                    jQuery('#reset-filters').off('click').on('click', function (e) {
                        e.preventDefault();
                        jQuery('.select2-multi').val(null).trigger('change');
                        jQuery('#search-input').val('');
                        jQuery('#filter-date-from').val('');
                        jQuery('#filter-date-to').val('');
                        clearSavedFilter();
                        window.currentPage = 1;
                        window.loadLeadsNow();
                    });

                    jQuery('#create-lead-btn, .create-lead-btn').off('click').on('click', function () {
                        if (typeof openCreateLeadModal === 'function') {
                            openCreateLeadModal();
                        }
                    });

                    jQuery('#import-lead-btn').off('click').on('click', function () {
                        openImportLeadModal();
                    });

                    // --- Saved Filter click events ---
                    jQuery('.saved-filter-item').off('click').on('click', function (e) {
                        e.preventDefault();
                        e.stopPropagation();

                        const filterId = String(jQuery(this).data('filter-id'));
                        const filterName = jQuery(this).data('filter-name');

                        console.log('Saved filter clicked:', filterName, filterId);

                        const index = window.leadsState.activeFilterIds.indexOf(filterId);

                        if (index !== -1) {
                            console.log('Toggling filter OFF');
                            window.leadsState.activeFilterIds.splice(index, 1);
                            window.leadsState.activeFilterNames.splice(index, 1);
                        } else {
                            console.log('Toggling filter ON');
                            window.leadsState.activeFilterIds.push(filterId);
                            window.leadsState.activeFilterNames.push(filterName);

                            // Apply conditions to UI
                            const conditions = jQuery(this).data('conditions');
                            if (conditions) {
                                // Group triggers into one call if possible or handle them safely
                                if (conditions.stage) jQuery('#filter-stage').val(conditions.stage).trigger('change.select2');
                                if (conditions.source) jQuery('#filter-source').val(conditions.source).trigger('change.select2');
                                if (conditions.product_id) jQuery('#filter-product').val(conditions.product_id).trigger('change.select2');
                                if (conditions.assigned_to) jQuery('#filter-assigned').val(conditions.assigned_to).trigger('change.select2');
                                if (conditions.search) jQuery('#search-input').val(conditions.search);
                                if (conditions.date_from) jQuery('#filter-date-from').val(conditions.date_from);
                                if (conditions.date_to) jQuery('#filter-date-to').val(conditions.date_to);

                                // Manually trigger a single change event on one of them to refresh the table 
                                // (since they are grouped, just calling loadLeadsNow explicitly is cleaner)
                                jQuery('#filter-stage').trigger('change');
                            }
                        }

                        window.currentPage = 1;
                        updateSavedFilterUI();
                        window.loadLeadsNow();

                        // Removed auto panel close to allow multi-select
                    });

                    // --- Clear saved filter badge link ---
                    jQuery(document).off('click', '#clear-saved-filter').on('click', '#clear-saved-filter', function (e) {
                        e.preventDefault();
                        console.log('Clear badge clicked');
                        clearSavedFilter();
                        window.currentPage = 1;
                        window.loadLeadsNow();
                    });
                }

                function clearSavedFilter() {
                    console.log('clearSavedFilter() called');
                    window.leadsState.activeFilterIds = [];
                    window.leadsState.activeFilterNames = [];
                    updateSavedFilterUI();
                }

                function updateSavedFilterUI() {
                    const activeFilterIds = window.leadsState.activeFilterIds || [];
                    const activeFilterNames = window.leadsState.activeFilterNames || [];

                    // Strip active class from all
                    jQuery('.saved-filter-item').removeClass('active-filter');

                    if (activeFilterIds.length > 0) {
                        jQuery('#active-filter-badge').removeClass('d-none');

                        // Set text
                        let badgeText = activeFilterNames.length === 1
                            ? activeFilterNames[0]
                            : activeFilterNames.length + ' Filters Applied';
                        jQuery('#active-filter-name').text(badgeText);

                        jQuery('#lead-filters-toggle-btn').addClass('filter-active');

                        // Highlight active items
                        activeFilterIds.forEach(id => {
                            jQuery('.saved-filter-item[data-filter-id="' + id + '"]').addClass('active-filter');
                        });
                    } else {
                        jQuery('#active-filter-badge').addClass('d-none');
                        jQuery('#active-filter-name').text('');
                        jQuery('#lead-filters-toggle-btn').removeClass('filter-active');
                    }
                }
                window.exportLeadsExcel = function exportLeadsExcel() {
                    const filters = {
                        stage: jQuery('#filter-stage').val() || [],
                        source: jQuery('#filter-source').val() || [],
                        product_id: jQuery('#filter-product').val() || [],
                        assigned_to: jQuery('#filter-assigned').val() || [],
                        search: jQuery('#search-input').val() || '',
                        date_from: jQuery('#filter-date-from').val() || '',
                        date_to: jQuery('#filter-date-to').val() || ''
                    };

                    // Include complex rules if any
                    if (window.leadsState && window.leadsState.activeRules && window.leadsState.activeRules.length > 0) {
                        filters.filter_rules = window.leadsState.activeRules;
                        filters.filter_logic = window.leadsState.activeLogic || 'AND';
                    }

                    if (window.leadsState && window.leadsState.activeFilterId) {
                        filters.filter_id = window.leadsState.activeFilterId;
                    }

                    const queryString = jQuery.param(filters);
                    window.location.href = '{{ route("admin.leads.export.excel") }}?' + queryString;
                };

                window.loadLeadsNow = function loadLeadsNow() {
                    if (window.leadsState.isLoading) return;
                    window.leadsState.isLoading = true;

                    let activeNames = (window.leadsState.activeFilterNames || []).join(', ') || 'No Saved Filter';
                    console.log('=== LOADING LEADS ===', activeNames);

                    currentFilters = {
                        stage: jQuery('#filter-stage').val() || [],
                        source: jQuery('#filter-source').val() || [],
                        product_id: jQuery('#filter-product').val() || [],
                        assigned_to: jQuery('#filter-assigned').val() || [],
                        search: jQuery('#search-input').val() || '',
                        date_from: jQuery('#filter-date-from').val() || '',
                        date_to: jQuery('#filter-date-to').val() || '',
                        page: window.currentPage
                    };

                    // Append saved filter_ids if set
                    if (window.leadsState.activeFilterIds && window.leadsState.activeFilterIds.length > 0) {
                        currentFilters.filter_ids = window.leadsState.activeFilterIds;
                    }

                    console.log('Applied Filters:', currentFilters);

                    jQuery.ajax({
                        url: '{{ route("admin.leads.index") }}',
                        type: 'GET',
                        data: currentFilters,
                        dataType: 'json',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json'
                        },
                        success: function (response) {
                            window.leadsState.isLoading = false;
                            if (response && response.success && response.data) {
                                if (response.permissions) {
                                    window.LeadPermissions = {
                                        canCreate: response.permissions.can_create,
                                        canEdit: response.permissions.can_edit,
                                        canDelete: response.permissions.can_delete
                                    };
                                }
                                renderLeadsTable(response.data);
                                renderPagination(response.pagination);
                            } else {
                                jQuery('#leads-tbody').html('<tr><td colspan="12" class="text-center text-danger">Invalid response format</td></tr>');
                            }
                        },
                        error: function (xhr, status, error) {
                            window.leadsState.isLoading = false;
                            console.error('Error:', status, error);
                            jQuery('#leads-tbody').html('<tr><td colspan="12" class="text-center text-danger">Error: ' + status + ' - ' + error + '</td></tr>');
                        }
                    });
                }

                function renderLeadsTable(leads) {
                    let html = '';
                    if (!leads || leads.length === 0) {
                        html = '<tr><td colspan="12" class="text-center py-4">No leads found</td></tr>';
                    } else {
                        leads.forEach(function (lead, index) {
                            const serialNumber = ((window.currentPage - 1) * 25) + index + 1;

                            let statusBadges = '';
                            if (lead.is_blocked) {
                                statusBadges += ' <span class="badge badge-warning">Blocked</span>';
                            }
                            if (lead.is_reported) {
                                statusBadges += ' <span class="badge badge-danger">Reported</span>';
                            }
                            if (lead.is_proper) {
                                statusBadges += ' <span class="badge badge-success">Proper</span>';
                            }

                            html += `<tr>
                                                <td><input type="checkbox" class="lead-checkbox" data-lead-id="${lead.id}"></td>
                                                <td>${serialNumber}</td>
                                                <td>
                                                    <a href="javascript:void(0)" onclick="viewLead(${lead.id})"><strong>${lead.full_name}</strong></a>${statusBadges}
                                                    <div class="mt-1 small">
                                                        <span class="text-success" title="Incoming Calls"><i class="fa fa-phone-square"></i> ${lead.incoming_count || 0}</span>
                                                        <span class="text-primary ms-2" title="Outgoing Calls"><i class="fa fa-external-link"></i> ${lead.outgoing_count || 0}</span>
                                                    </div>
                                                    ${lead.last_call_at ? `
                                                        <div class="mt-1 d-flex flex-column gap-1" style="font-size: 10.5px; opacity: 0.85; line-height: 1.2;">
                                                            <span class="text-muted">
                                                                <i class="fa fa-history me-1"></i>Last Call: <strong>${lead.last_call_at}</strong>
                                                            </span>
                                                            ${lead.last_call_note ? `
                                                                <span class="text-dark bg-light px-1 py-1 rounded" style="border-left: 2px solid #667eea; max-width: 180px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="${lead.last_call_note}">
                                                                    <i class="fa fa-quote-left me-1 text-primary"></i>${lead.last_call_note}
                                                                </span>
                                                            ` : ''}
                                                        </div>
                                                    ` : '<div class="mt-1 text-muted small"><i class="fa fa-phone-slash me-1"></i>No calls yet</div>'}
                                                </td>
                                                <td>${lead.phone}</td>
                                                <td>${lead.reentry_count || 0}</td>
                                                <td><span class="badge badge-light-primary">${lead.source_platform}</span></td>
                                                <td>${lead.product_name}</td>
                                                <td>
                                                    <span class="badge badge-${getStageColor(lead.lead_stage)}">${lead.lead_stage}</span>
                                                    ${lead.sub_status ? `<div class="mt-1"><span class="badge badge-light-dark" style="font-size: 10.5px;"><i class="fa fa-angle-right me-1 text-muted"></i>${lead.sub_status}</span></div>` : ''}
                                                </td>
                                                <td>
                                                    ${lead.first_call_time ? `<small class="d-block text-muted mb-1">${lead.first_call_time}</small>` : ''}
                                                    ${lead.first_call_diff ? `<span class="badge badge-light-dark"><i class="fa fa-clock-o me-1"></i>${lead.first_call_diff}</span>` : '<span class="text-muted small">Not called</span>'}
                                                </td>
                                                <td>${lead.assigned_to}</td>
                                                <td><small>${lead.created_at}</small></td>
                                                <td>
                                                    <div class="btn-group btn-group-sm">
                                                            <button class="tc-action btn btn-info btn-sm" onclick="viewLead(${lead.id})" title="View" aria-label="View" data-action="view"><i class="fa-solid fa-eye" aria-hidden="true"></i></button>
                                                        ${(window.LeadPermissions && window.LeadPermissions.canEdit) ? `<button class="tc-action btn btn-warning btn-sm" onclick="editLead(${lead.id})" title="Edit" aria-label="Edit" data-action="edit"><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i></button>` : ''}
                                                        ${(window.LeadPermissions && window.LeadPermissions.canDelete) ? `<button type="button" class="tc-action" onclick="deleteLead(${lead.id})" title="Delete lead" aria-label="Delete lead" data-action="delete"><i class="fa-solid fa-trash-can" aria-hidden="true"></i></button>` : ''}
                                                         <button class="btn btn-secondary btn-sm" onclick="reassignLead(${lead.id})" title="Reassign">
                                                             <i class="fa fa-exchange"></i>
                                                         </button>
                                                     </div>
                                                </td>
                                            </tr>`;
                        });
                    }

                    jQuery('#leads-tbody').html(html);
                }

                function renderPagination(pagination) {
                    if (!pagination) return;

                    jQuery('#pagination-info').html(`Showing ${pagination.current_page} of ${pagination.last_page} pages (${pagination.total} total)`);

                    let html = '';
                    if (pagination.current_page > 1) {
                        html += `<li class="page-item"><a class="page-link" href="#" onclick="changePage(${pagination.current_page - 1}); return false;">Previous</a></li>`;
                    }

                    for (let i = 1; i <= pagination.last_page; i++) {
                        if (i === pagination.current_page) {
                            html += `<li class="page-item active"><span class="page-link">${i}</span></li>`;
                        } else if (i === 1 || i === pagination.last_page || (i >= pagination.current_page - 2 && i <= pagination.current_page + 2)) {
                            html += `<li class="page-item"><a class="page-link" href="#" onclick="changePage(${i}); return false;">${i}</a></li>`;
                        } else if (i === pagination.current_page - 3 || i === pagination.current_page + 3) {
                            html += `<li class="page-item disabled"><span class="page-link">...</span></li>`;
                        }
                    }

                    if (pagination.current_page < pagination.last_page) {
                        html += `<li class="page-item"><a class="page-link" href="#" onclick="changePage(${pagination.current_page + 1}); return false;">Next</a></li>`;
                    }

                    jQuery('#pagination-links').html(html);
                }

                window.changePage = function (page) {
                    window.currentPage = page;
                    window.loadLeadsNow();
                };

                window.getStageColor = function getStageColor(stage) {
                    if (!stage) return 'secondary';
                    const s = stage.toLowerCase();
                    const colors = {
                        'new': 'info',
                        'contacted': 'primary',
                        'qualified': 'warning',
                        'converted': 'success',
                        'lost': 'danger'
                    };
                    return colors[s] || 'secondary';
                };

                window.getPriorityColor = function getPriorityColor(priority) {
                    const colors = {
                        'low': 'success',
                        'medium': 'warning',
                        'high': 'danger'
                    };
                    return colors[priority] || 'secondary';
                };

                if (document.readyState === 'loading') {
                    document.addEventListener('DOMContentLoaded', initializeLeads);
                } else {
                    initializeLeads();
                }

                window.addEventListener('load', initializeLeads);
            })();
        </script>
    @endpush
@endsection

@section('offcanvas')
    <!-- Custom Backdrop -->
    <div id="lead-filters-backdrop"></div>

    <!-- Saved Filters Custom Panel -->
    <div id="customLeadFiltersPanel" data-is-custom="true">
        <div class="panel-header border-bottom">
            <div>
                <h5 class="offcanvas-title text-white mb-0">
                    <i class="fa fa-filter me-2"></i>Lead Filters
                </h5>
                <small class="text-white-50">Saved filters &amp; query builder</small>
            </div>
            <button type="button" class="btn-close btn-close-white close-panel-btn" aria-label="Close"></button>
        </div>

        {{-- Tabs --}}
        <ul class="nav nav-tabs nav-fill px-0 border-bottom" id="filter-panel-tabs" role="tablist" style="flex-shrink:0;">
            <li class="nav-item">
                <a class="nav-link active py-2" id="tab-saved" data-bs-toggle="tab" href="#panel-saved" role="tab"
                    style="font-size:13px;">
                    <i class="fa fa-bookmark-o me-1"></i> Saved Filters
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link py-2" id="tab-qb" data-bs-toggle="tab" href="#panel-qb" role="tab"
                    style="font-size:13px;">
                    <i class="fa fa-sliders me-1"></i> Query Builder
                </a>
            </li>
        </ul>

        <div class="tab-content panel-body" style="overflow-y:auto;flex:1;">

            {{-- ─── TAB 1: Saved Filters ─── --}}
            <div class="tab-pane fade show active" id="panel-saved" role="tabpanel">
                @if($savedFilters->isEmpty())
                    <div class="text-center py-5 px-4">
                        <i class="fa fa-filter fa-3x text-muted mb-3"></i>
                        <p class="text-muted mb-3">No saved filters yet.<br>Use the Query Builder tab.</p>
                        @can('filters.create')
                        <a href="{{ route('admin.filters.create') }}" class="btn btn-primary btn-sm">
                            <i class="fa fa-plus me-1"></i> Add New Filter
                        </a>
                        @endcan
                    </div>
                @else
                    @php
                        $globalFilters = $savedFilters->where('is_global', true);
                        $personalFilters = $savedFilters->where('is_global', false);
                    @endphp

                    @if($globalFilters->isNotEmpty())
                        <div class="px-3 pt-3 pb-1">
                            <small class="text-uppercase text-muted fw-semibold" style="font-size: 0.7rem; letter-spacing: 0.08em;">
                                <i class="fa fa-globe me-1"></i>Global Filters
                            </small>
                        </div>
                        @foreach($globalFilters as $filter)
                            <div class="saved-filter-item px-3 py-2 border-bottom" data-filter-id="{{ $filter->id }}"
                                data-filter-name="{{ $filter->name }}" data-conditions="{{ json_encode($filter->filter_conditions) }}"
                                role="button">
                                <div class="d-flex align-items-center justify-content-between">
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="filter-icon-wrap"
                                            style="width:32px;height:32px;border-radius:8px;background:linear-gradient(135deg,#667eea,#764ba2);display:flex;align-items:center;justify-content:center;">
                                            <i class="fa fa-filter text-white" style="font-size:12px;"></i>
                                        </div>
                                        <div>
                                            <div class="fw-semibold" style="font-size:0.875rem;">{{ $filter->name }}</div>
                                            <small class="text-muted"
                                                style="font-size:0.75rem;">{{ Str::limit($filter->description ?? $filter->getConditionsSummary(), 40) }}</small>
                                        </div>
                                    </div>
                                    <i class="fa fa-chevron-right text-muted" style="font-size:11px;"></i>
                                </div>
                            </div>
                        @endforeach
                    @endif

                    @if($personalFilters->isNotEmpty())
                        <div class="px-3 pt-3 pb-1">
                            <small class="text-uppercase text-muted fw-semibold" style="font-size: 0.7rem; letter-spacing: 0.08em;">
                                <i class="fa fa-user me-1"></i>My Filters
                            </small>
                        </div>
                        @foreach($personalFilters as $filter)
                            <div class="saved-filter-item px-3 py-2 border-bottom" data-filter-id="{{ $filter->id }}"
                                data-filter-name="{{ $filter->name }}" data-conditions="{{ json_encode($filter->filter_conditions) }}"
                                role="button">
                                <div class="d-flex align-items-center justify-content-between">
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="filter-icon-wrap"
                                            style="width:32px;height:32px;border-radius:8px;background:linear-gradient(135deg,#11998e,#38ef7d);display:flex;align-items:center;justify-content:center;">
                                            <i class="fa fa-filter text-white" style="font-size:12px;"></i>
                                        </div>
                                        <div>
                                            <div class="fw-semibold" style="font-size:0.875rem;">{{ $filter->name }}</div>
                                            <small class="text-muted"
                                                style="font-size:0.75rem;">{{ Str::limit($filter->description ?? $filter->getConditionsSummary(), 40) }}</small>
                                        </div>
                                    </div>
                                    <i class="fa fa-chevron-right text-muted" style="font-size:11px;"></i>
                                </div>
                            </div>
                        @endforeach
                    @endif

                    <div class="p-3 border-top d-flex align-items-center justify-content-between gap-2">
                        <a href="{{ route('admin.filters.index') }}" class="btn btn-outline-secondary btn-sm">
                            <i class="fa fa-cog me-1"></i> Manage Filters
                        </a>
                        @can('filters.create')
                        <a href="{{ route('admin.filters.create') }}" class="btn btn-primary btn-sm">
                            <i class="fa fa-plus me-1"></i> Add New Filter
                        </a>
                        @endcan
                    </div>
                @endif
            </div>

            {{-- ─── TAB 2: Query Builder ─── --}}
            <div class="tab-pane fade" id="panel-qb" role="tabpanel">
                <div class="p-3">

                    {{-- AND / OR toggle --}}
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="text-muted" style="font-size:12px;">Match rules using:</span>
                        <div class="btn-group btn-group-sm">
                            <button type="button" class="btn btn-primary active" id="pqb-btn-and"
                                data-value="AND">AND</button>
                            <button type="button" class="btn btn-outline-primary" id="pqb-btn-or"
                                data-value="OR">OR</button>
                        </div>
                    </div>

                    {{-- Rules area --}}
                    <div id="pqb-rules-container">
                        <div class="text-center text-muted py-4" id="pqb-empty-msg" style="font-size:13px;">
                            <i class="fa fa-plus-circle fa-2x mb-2 d-block text-muted"></i>
                            Add a rule to get started
                        </div>
                    </div>

                    {{-- Add rule button --}}
                    <button class="btn btn-outline-primary btn-sm w-100 mt-2" id="pqb-add-rule">
                        <i class="fa fa-plus me-1"></i> Add Rule
                    </button>

                </div>

                {{-- Sticky footer --}}
                <div class="border-top p-3 d-flex gap-2" style="position:sticky;bottom:0;background:#fff;flex-shrink:0;">
                    <button class="tc-action btn btn-secondary btn-sm" id="pqb-clear" style="flex:0 0 auto;" title="Clear query" aria-label="Clear query"><i class="fa-solid fa-trash-can" aria-hidden="true"></i></button>
                    <button class="btn btn-primary btn-sm w-100" id="pqb-apply">
                        <i class="fa fa-search me-1"></i> Apply to Leads
                    </button>
                </div>
            </div>

        </div>
    </div>

    {{-- Hidden template for a panel query rule row --}}
    <template id="pqb-rule-template">
        <div class="pqb-rule border rounded mb-2 p-2 bg-light" data-pqb-id="">
            <div class="d-flex gap-1 mb-1">
                <select class="form-control form-control-sm pqb-field" style="flex:1;">
                    <option value="">— Field —</option>
                </select>
                <button type="button" class="btn btn-sm btn-outline-danger pqb-del" style="flex:0 0 auto;"><i
                        class="fa fa-times"></i></button>
            </div>
            <div class="d-flex gap-1">
                <select class="form-control form-control-sm pqb-operator" disabled style="flex:1;">
                    <option value="">— Operator —</option>
                </select>
            </div>
            <div class="pqb-value-wrap mt-1">
                <input type="text" class="form-control form-control-sm" placeholder="Value..." disabled>
            </div>
        </div>
    </template>

    <!-- Edit Lead Modal -->
    <div class="modal fade" id="leadModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content" id="lead-modal-content">
                <!-- Content will be loaded via AJAX -->
            </div>
        </div>
    </div>

    <!-- Reassign Lead Modal -->
    <div class="modal fade" id="reassignModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Reassign Lead</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="reassign-form">
                    <div class="modal-body">
                        <input type="hidden" id="reassign-lead-id">
                        <div class="mb-3">
                            <label class="form-label">Assign To</label>
                            <select class="form-select" id="reassign-to-user" required></select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Reason (Optional)</label>
                            <textarea class="form-control" id="reassign-reason" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Reassign</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Block/Report Modals -->
    <div class="modal fade" id="blockModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Block Lead</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="block-form">
                    <div class="modal-body">
                        <input type="hidden" id="block-lead-id">
                        <div class="mb-3">
                            <label class="form-label">Reason for Blocking <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="block-reason" rows="3" required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-warning">Block Lead</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="reportModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Report Lead</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="report-form">
                    <div class="modal-body">
                        <input type="hidden" id="report-lead-id">
                        <div class="mb-3">
                            <label class="form-label">Reason for Reporting <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="report-reason" rows="3" required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger">Report Lead</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <!-- Bulk Reassign Modal -->
    @include('admin.leads.partials.bulk-reassign-modal')

    <!-- Bulk Assign Product Modal -->
    @include('admin.leads.partials.bulk-assign-product-modal')
@endsection