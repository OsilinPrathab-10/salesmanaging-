@extends('layouts.master')

@section('title', 'Call Records & Attachments')

@section('main_content')
    <div class="container-fluid">
        <div class="page-title">
            <div class="row">
                <div class="col-6">
                    <h3>Call Records & Attachments</h3>
                </div>
                <div class="col-6">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}"><i data-feather="home"></i></a>
                        </li>
                        <li class="breadcrumb-item">Leads</li>
                        <li class="breadcrumb-item active">Call Records</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <div class="container-fluid">
        <form id="call-record-filters" class="card tc-call-filters" aria-labelledby="call-filter-title" novalidate>
            <div class="tc-call-filter-header">
                <span class="tc-call-filter-mark" aria-hidden="true"><i class="fa-solid fa-sliders"></i></span>
                <div>
                    <h2 id="call-filter-title">Filters</h2>
                    <p>Find calls and lead documents.</p>
                </div>
                <button type="reset" id="reset-call-filters" class="btn btn-sm tc-call-filter-reset" disabled>
                    <i class="fa-solid fa-rotate-left" aria-hidden="true"></i> Reset filters
                </button>
            </div>

            <div class="tc-call-filter-grid">
                <div class="tc-call-filter-search">
                    <label for="filter-search" class="form-label">Search</label>
                    <div class="tc-call-search-input">
                        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                        <input type="search" id="filter-search" class="form-control" autocomplete="off"
                               placeholder="Lead name, phone, or document">
                    </div>
                </div>

                <div>
                    <label for="filter-salesman" class="form-label">Team member</label>
                    <select id="filter-salesman" class="form-select">
                        <option value="">All team members</option>
                        @foreach($users as $user)
                            <option value="{{ $user->id }}">{{ $user->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="filter-source" class="form-label">Call source</label>
                    <select id="filter-source" class="form-select" aria-describedby="call-filter-source-note">
                        <option value="">All sources</option>
                        <option value="dialer">Dialer</option>
                        <option value="whatsapp">WhatsApp</option>
                        <option value="manual">Manual</option>
                    </select>
                </div>

                <fieldset class="tc-call-date-group">
                    <legend class="form-label">Date range</legend>
                    <div class="tc-call-date-inputs">
                        <div>
                            <label for="filter-date-from" class="visually-hidden">Start date</label>
                            <input type="date" id="filter-date-from" class="form-control" aria-describedby="call-filter-date-error">
                        </div>
                        <span aria-hidden="true">to</span>
                        <div>
                            <label for="filter-date-to" class="visually-hidden">End date</label>
                            <input type="date" id="filter-date-to" class="form-control" aria-describedby="call-filter-date-error">
                        </div>
                    </div>
                    <p id="call-filter-date-error" class="tc-call-filter-error" role="alert" hidden>End date must be on or after the start date.</p>
                </fieldset>
            </div>

            <div class="tc-call-filter-footer">
                <span id="call-filter-status" role="status">No filters applied</span>
                <span id="call-filter-source-note">Call source applies only to call records.</span>
            </div>
        </form>

        <!-- Call Records Table -->
        <div class="card">
            <div class="card-header">
                <h5><i class="fa fa-phone"></i> Call Records (<span id="total-records">0</span>)</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>S.No.</th>
                                <th>Lead</th>
                                <th>Salesman</th>
                                <th>Call Type</th>
                                <th>Source</th>
                                <th>Call Date &amp; Time</th>
                                <th>Duration</th>
                                <th>Status</th>
                                <th>Followup Notes</th>
                                <th>Recording</th>
                            </tr>
                        </thead>
                        <tbody id="call-records-tbody">
                            <tr>
                                <td colspan="10" class="text-center">
                                    <div class="spinner-border text-primary" role="status">
                                        <span class="visually-hidden">Loading...</span>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div class="d-flex justify-content-between align-items-center mt-3">
                    <div id="pagination-info" class="text-muted"></div>
                    <nav>
                        <ul class="pagination" id="pagination-controls"></ul>
                    </nav>
                </div>
            </div>
        </div>

        <!-- Documents List Section -->
        <div class="card mt-3">
            <div class="card-header">
                <h5><i class="fa fa-folder-open"></i> Lead Documents</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>S.No.</th>
                                <th>Lead Name</th>
                                <th>Document Title</th>
                                <th>File Name</th>
                                <th>Size</th>
                                <th>Type</th>
                                <th>Uploaded Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="documents-tbody">
                            <tr>
                                <td colspan="8" class="text-center">
                                    <div class="spinner-border text-primary" role="status">
                                        <span class="visually-hidden">Loading...</span>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div class="d-flex justify-content-between align-items-center mt-3">
                    <div id="documents-pagination-info" class="text-muted"></div>
                    <nav>
                        <ul class="pagination" id="documents-pagination-controls"></ul>
                    </nav>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        let currentPage = 1;
        let documentsPage = 1;
        let debounceTimer;
        let callRecordsRequest;
        let documentsRequest;
        let appliedFilters = {};
        let appliedCallSource = '';

        function sharedFilters() {
            return {
                salesman: $('#filter-salesman').val(),
                date_from: $('#filter-date-from').val(),
                date_to: $('#filter-date-to').val(),
                search: $('#filter-search').val().trim()
            };
        }

        // Load documents function
        function loadDocuments() {
            documentsRequest?.abort();
            documentsRequest = $.ajax({
                url: '{{ route("admin.call-records.documents") }}',
                method: 'GET',
                data: { ...appliedFilters, page: documentsPage },
                success: function (response) {
                    if (response.success) {
                        renderDocumentsTable(response.data, response.pagination);
                        renderDocumentsPagination(response.pagination);
                    }
                },
                error: function (_, status) {
                    if (status === 'abort') return;
                    jQuery('#documents-tbody').html('<tr><td colspan="8" class="text-center text-danger">Error loading documents</td></tr>');
                }
            });
        }

        function renderDocumentsTable(documents, pagination) {
            let html = '';
            if (!documents || documents.length === 0) {
                html = '<tr><td colspan="8" class="text-center py-4">No documents found</td></tr>';
            } else {
                documents.forEach(function (doc, index) {
                    const serialNumber = ((documentsPage - 1) * pagination.per_page) + index + 1;
                    const typeIcon = getFileIcon(doc.attachment_type);

                    html += `<tr>
                                                                <td>${serialNumber}</td>
                                                                <td><a href="{{ url('admin/leads') }}/${doc.lead_id}" class="fw-bold text-primary">${doc.lead_name}</a></td>
                                                                <td>${doc.title}</td>
                                                                <td><i class="fa ${typeIcon}"></i> ${doc.file_name}</td>
                                                                <td>${doc.formatted_file_size}</td>
                                                                <td><span class="badge badge-light-primary">${doc.attachment_type}</span></td>
                                                                <td><small>${doc.uploaded_at}</small></td>
                                                                <td>
                                                                    <div class="btn-group btn-group-sm">
                                                                        <a href="${doc.file_url}" target="_blank" class="tc-action btn btn-info btn-sm" title="View" aria-label="View" data-action="view"><i class="fa-solid fa-eye" aria-hidden="true"></i></a>
                                                                        <a href="${doc.file_url}" download class="btn btn-primary btn-sm" title="Download">
                                                                            <i class="fa fa-download"></i>
                                                                        </a>
                                                                    </div>
                                                                </td>
                                                            </tr>`;
                });
            }
            jQuery('#documents-tbody').html(html);
        }

        function renderDocumentsPagination(pagination) {
            if (!pagination) return;

            jQuery('#documents-pagination-info').html(`Showing page ${pagination.current_page} of ${pagination.last_page} (${pagination.total} total documents)`);

            let html = '';
            if (pagination.current_page > 1) {
                html += `<li class="page-item"><a class="page-link" href="#" onclick="changeDocumentsPage(${pagination.current_page - 1}); return false;">Previous</a></li>`;
            }

            for (let i = 1; i <= pagination.last_page; i++) {
                if (i === pagination.current_page) {
                    html += `<li class="page-item active"><span class="page-link">${i}</span></li>`;
                } else if (i === 1 || i === pagination.last_page || (i >= pagination.current_page - 2 && i <= pagination.current_page + 2)) {
                    html += `<li class="page-item"><a class="page-link" href="#" onclick="changeDocumentsPage(${i}); return false;">${i}</a></li>`;
                }
            }

            if (pagination.current_page < pagination.last_page) {
                html += `<li class="page-item"><a class="page-link" href="#" onclick="changeDocumentsPage(${pagination.current_page + 1}); return false;">Next</a></li>`;
            }

            jQuery('#documents-pagination-controls').html(html);
        }

        function changeDocumentsPage(page) {
            documentsPage = page;
            loadDocuments();
        }

        function getFileIcon(type) {
            const icons = {
                'image': 'fa-file-image-o',
                'document': 'fa-file-pdf-o',
                'spreadsheet': 'fa-file-excel-o',
                'other': 'fa-file-o'
            };
            return icons[type] || 'fa-file-o';
        }

        // Call Records Functions
        function showNotify(message, type) {
            $.notify({
                message: message
            }, {
                type: type,
                allow_dismiss: true,
                newest_on_top: true,
                placement: {
                    from: 'top',
                    align: 'right'
                },
                offset: 20,
                spacing: 10,
                z_index: 1031,
                delay: 3000,
                timer: 1000,
                animate: {
                    enter: 'animated fadeInRight',
                    exit: 'animated fadeOutRight'
                }
            });
        }

        function loadCallRecords(page = 1) {
            currentPage = page;

            callRecordsRequest?.abort();
            callRecordsRequest = $.ajax({
                url: '{{ route("admin.call-records.data") }}
                method: 'GET',
                data: {
                    ...appliedFilters,
                    page: page,
                    call_source: appliedCallSource,
                    per_page: 25
                },
                success: function (response) {
                    if (response.success) {
                        renderTable(response.data, response.pagination);
                        renderPagination(response.pagination);
                        $('#total-records').text(response.pagination.total_records);
                    }
                },
                error: function (_, status) {
                    if (status === 'abort') return;
                    showNotify('Error loading call records', 'danger');
                    $('#call-records-tbody').html('<tr><td colspan="10" class="text-center text-danger">Error loading data</td></tr>');
                }
            });
        }

        function renderTable(data, pagination) {
            let html = '';

            if (data.length === 0) {
                html = '<tr><td colspan="10" class="text-center text-muted">No call records found</td></tr>';
            } else {
                data.forEach((record, index) => {
                    const serialNumber = (pagination.current_page - 1) * pagination.per_page + index + 1;

                    let statusBadge = record.status === 'answered'
                        ? '<span class="badge badge-success">Answered</span>'
                        : '<span class="badge badge-danger">Failed</span>';

                    const callTypeIcons = {
                        'incoming': '<i class="fa fa-phone-square text-success me-1"></i>',
                        'outgoing': '<i class="fa fa-phone text-primary me-1"></i>',
                        'missed': '<i class="fa fa-phone text-danger me-1"></i>',
                    };
                    const callTypeIcon = callTypeIcons[record.call_type] || '<i class="fa fa-phone me-1"></i>';
                    const callTypeLabel = record.call_type
                        ? record.call_type.charAt(0).toUpperCase() + record.call_type.slice(1)
                        : '—';
                    const callTypeBadge = `${callTypeIcon}<span class="text-capitalize">${callTypeLabel}</span>`;

                    const sourceLabels = { dialer: '📞 Dialer', whatsapp: '💬 WhatsApp', manual: '✍️ Manual' };
                    const sourceColors = { dialer: 'badge-light-primary', whatsapp: 'badge-light-success', manual: 'badge-light-secondary' };
                    const src = record.call_source || 'dialer';
                    const sourceBadge = `<span class="badge ${sourceColors[src] || 'badge-light-primary'}">${sourceLabels[src] || src}</span>`;

                    let recordingHtml = '';
                    if (record.has_recording) {
                        recordingHtml = `
                                        <audio controls style="height: 35px; width: 200px;">
                                            <source src="${record.recording_url}" type="audio/mpeg">
                                            <source src="${record.recording_url}" type="audio/mp4">
                                            <source src="${record.recording_url}" type="audio/x-m4a">
                                        </audio>
                                        <a href="${record.recording_url}" download class="btn btn-sm btn-outline-primary ms-1">
                                            <i class="fa fa-download"></i>
                                        </a>
                                        `;
                    } else {
                        recordingHtml = '<span class="text-muted">No recording</span>';
                    }

                    html += `
                                        <tr>
                                            <td>${serialNumber}</td>
                                            <td>
                                                <a href="{{ url('admin/leads') }}/${record.lead.id}" class="fw-bold text-primary">
                                                    ${record.lead.name}
                                                </a><br>
                                                <small class="text-muted">${record.lead.phone}</small>
                                            </td>
                                            <td>${record.salesman.name}</td>
                                            <td>${callTypeBadge}</td>
                                            <td>${sourceBadge}</td>
                                            <td>${record.called_at}</td>
                                            <td>${record.duration_formatted}</td>
                                            <td>${statusBadge}</td>
                                            <td>
                                                <div class="text-truncate" style="max-width: 200px;" title="${record.followup_notes}">
                                                    ${record.followup_notes}
                                                </div>
                                            </td>
                                            <td>${recordingHtml}</td>
                                        </tr>
                                        `;
                });
            }

            $('#call-records-tbody').html(html);
        }

        function renderPagination(pagination) {
            let info = `Showing ${pagination.from || 0} to ${pagination.to || 0} of ${pagination.total_records} records`;
            $('#pagination-info').text(info);

            let html = '';

            // Previous button
            if (pagination.current_page > 1) {
                html += `<li class="page-item"><a class="page-link" href="#"
                                                onclick="loadCallRecords(${pagination.current_page - 1}); return false;">Previous</a></li>`;
            } else {
                html += `<li class="page-item disabled"><span class="page-link">Previous</span></li>`;
            }

            // Page numbers
            for (let i = 1; i <= pagination.total_pages; i++) {
                if (i === pagination.current_page) {
                    html += `<li
                                            class="page-item active"><span class="page-link">${i}</span></li>`;
                } else if (i === 1 || i === pagination.total_pages || (i >= pagination.current_page - 2 && i <=
                    pagination.current_page + 2)) {
                    html += `<li class="page-item"><a class="page-link" href="#"
                                                    onclick="loadCallRecords(${i}); return false;">${i}</a></li>`;
                } else if (i === pagination.current_page - 3 || i === pagination.current_page + 3) {
                    html += `<li class="page-item disabled"><span class="page-link">...</span></li>`;
                }
            }

            // Next button
            if (pagination.current_page < pagination.total_pages) {
                html += `<li class="page-item"><a class="page-link"
                                                        href="#" onclick="loadCallRecords(${pagination.current_page + 1}); return false;">Next</a></li>`;
            } else {
                html += `<li class="page-item disabled"><span class="page-link">Next</span></li>`;
            }

            $('#pagination-controls').html(html);
        }


        function applyFilters() {
            clearTimeout(debounceTimer);

            const filters = sharedFilters();
            const { salesman, date_from, date_to, search } = filters;
            const source = $('#filter-source').val();
            const invalidRange = Boolean(date_from && date_to && date_from > date_to);
            const activeCount = [salesman, date_from || date_to, search, source].filter(Boolean).length;

            $('#reset-call-filters').prop('disabled', !activeCount);
            $('#filter-date-from, #filter-date-to').attr('aria-invalid', String(invalidRange));
            $('#call-filter-date-error').prop('hidden', !invalidRange);

            if (invalidRange) return;

            appliedFilters = filters;
            appliedCallSource = source;
            $('#call-filter-status').text(
                activeCount === 0 ? 'No filters applied' : `${activeCount} ${activeCount === 1 ? 'filter' : 'filters'} applied`
            );
            loadCallRecords(1);
            documentsPage = 1;
            loadDocuments();
        }

        $(function () {
            const form = $('#call-record-filters');

            applyFilters();
            form.on('submit', function (event) {
                event.preventDefault();
                applyFilters();
            });
            form.on('reset', function () {
                clearTimeout(debounceTimer);
                window.setTimeout(applyFilters, 0);
            });
            form.on('change', 'select, input[type="date"]', applyFilters);
            form.on('input', 'input[type="search"]', function () {
                clearTimeout(debounceTimer);
                debounceTimer = window.setTimeout(applyFilters, 300);
            });
        });
    </script>
@endpush