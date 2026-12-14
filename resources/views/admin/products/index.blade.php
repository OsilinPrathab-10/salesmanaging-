@extends('layouts.master')

@section('main_content')
    <div class="container-fluid">
        <div class="page-title">
            <div class="row">
                <div class="col-6">
                    <h3>Products</h3>
                </div>
                <div class="col-6">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}"><i data-feather="home"></i></a>
                        </li>
                        <li class="breadcrumb-item">Lead Options</li>
                        <li class="breadcrumb-item active">Products</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <div class="container-fluid">
        <div class="row">
            <div class="col-sm-12">
                <div class="card">
                    <div class="card-header pb-0">
                        <div class="d-flex justify-content-between align-items-center">
                            <h5>Product Management</h5>
                            <button class="btn btn-primary btn-sm" id="create-btn">
                                <i class="fa fa-plus"></i> Add New Product
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <!-- Filters -->
                        <div class="row mb-3">
                            <div class="col-md-3">
                                <select class="form-select form-select-sm" id="filter-status">
                                    <option value="">All Status</option>
                                    <option value="active">Active</option>
                                    <option value="inactive">Inactive</option>
                                </select>
                            </div>
                            <div class="col-md-7">
                                <input type="text" class="form-control form-control-sm" id="filter-search"
                                    placeholder="Search products...">
                            </div>
                            <div class="col-md-2">
                                <button class="btn btn-sm btn-secondary" id="reset-filters">
                                    <i class="fa fa-refresh"></i> Reset
                                </button>
                            </div>
                        </div>

                        <!-- Table -->
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>S.No</th>
                                        <th>Name</th>
                                        <th>Description</th>
                                        <th>Display Order</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="table-body">
                                    <tr>
                                        <td colspan="6" class="text-center py-4">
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

    <!-- Create/Edit Modal -->
    <div class="modal fade" id="formModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalLabel">Create Product</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="form">
                    <div class="modal-body">
                        <input type="hidden" id="item-id">

                        <div class="mb-3">
                            <label class="form-label">Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="name" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" id="description" rows="3"></textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Display Order</label>
                            <input type="number" class="form-control" id="display_order" value="0">
                        </div>

                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" id="is_active" checked>
                            <label class="form-check-label" for="is_active">Active</label>
                        </div>

                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="is_c2c">
                            <label class="form-check-label" for="is_c2c">Is C2C Product (Monthly Revenue)</label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Document Management Modal -->
    <div class="modal fade" id="docModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Manage Product Documents</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="doc-form" enctype="multipart/form-data" class="mb-4">
                        <input type="hidden" id="doc-product-id">
                        <div class="row">
                            <div class="col-md-5">
                                <input type="text" name="title" class="form-control"
                                    placeholder="Document Title (e.g. Brochure)" required>
                            </div>
                            <div class="col-md-5">
                                <input type="file" name="file" class="form-control" required>
                            </div>
                            <div class="col-md-2">
                                <button type="submit" class="btn btn-primary w-100">Upload</button>
                            </div>
                        </div>
                    </form>

                    <div class="table-responsive">
                        <table class="table table-bordered table-sm">
                            <thead class="bg-light">
                                <tr>
                                    <th>Title</th>
                                    <th>Size</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody id="doc-list">
                                <!-- JS populated -->
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            // Setup jQuery AJAX to always send proper headers
            $.ajaxSetup({
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                }
            });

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

            let currentPage = 1;

            $(document).ready(function () {
                loadData();

                $('#filter-status, #filter-search').on('change keyup', debounce(function () {
                    currentPage = 1;
                    loadData();
                }, 500));

                $('#reset-filters').on('click', function () {
                    $('#filter-status, #filter-search').val('');
                    currentPage = 1;
                    loadData();
                });

                $('#create-btn').on('click', openCreateModal);
                $('#form').on('submit', function (e) {
                    e.preventDefault();
                    save();
                });
                $('#doc-form').on('submit', uploadDoc);
            });

            function loadData() {
                $.ajax({
                    url: '{{ route("admin.products.index") }}',
                    method: 'GET',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    },
                    data: {
                        status: $('#filter-status').val(),
                        search: $('#filter-search').val(),
                        page: currentPage
                    },
                    success: function (response) {
                        if (response.success) {
                            renderTable(response.data, response.pagination);
                            renderPagination(response.pagination);
                        }
                    },
                    error: function () {
                        showNotify('Error loading data', 'danger');
                    }
                });
            }

            function renderTable(items, pagination) {
                let html = '';
                if (items.length === 0) {
                    html = '<tr><td colspan="6" class="text-center py-4">No products found</td></tr>';
                } else {
                    items.forEach(function (item, index) {
                        const serialNumber = pagination ? (pagination.current_page - 1) * pagination.per_page + index + 1 : index + 1;
                        const statusBadge = item.is_active ? 'badge-success' : 'badge-secondary';
                        const statusText = item.is_active ? 'Active' : 'Inactive';
                        const description = item.description ? item.description.substring(0, 50) + '...' : 'N/A';

                        html += `<tr>
                                                                                                                    <td>${serialNumber}</td>
                                                                                                                    <td><strong>${item.name}</strong></td>
                                                                                                                    <td><small>${description}</small></td>
                                                                                                                    <td>${item.display_order}</td>
                                                                                                                    <td><span class="badge ${statusBadge}">${statusText}</span></td>
                                                                                                                    <td>
                                                                                                                        <div class="btn-group btn-group-sm">
                                                                                                                            <button class="tc-action btn btn-warning btn-sm" onclick="edit(${item.id})" title="Edit" aria-label="Edit" data-action="edit"><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i></button>
                                                                                                                            <button class="btn btn-info btn-sm" onclick="manageDocuments(${item.id})" title="Manage Documents">
                                                                                                                                <i class="fa fa-file-text"></i>
                                                                                                                            </button>
                                                                                                                            <button class="btn btn-${item.is_active ? 'secondary' : 'success'} btn-sm" onclick="toggleStatus(${item.id})" title="Toggle Status">
                                                                                                                                <i class="fa fa-${item.is_active ? 'eye-slash' : 'eye'}"></i>
                                                                                                                            </button>
                                                                                                                            <button class="tc-action btn btn-danger btn-sm" onclick="deleteItem(${item.id})" title="Delete" aria-label="Delete" data-action="delete"><i class="fa-solid fa-trash-can" aria-hidden="true"></i></button>
                                                                                                                        </div>
                                                                                                                    </td>
                                                                                                                </tr>`;
                    });
                }
                $('#table-body').html(html);
            }

            function renderPagination(pagination) {
                if (!pagination) {
                    $('#pagination-info').html('');
                    $('#pagination-links').html('');
                    return;
                }
                $('#pagination-info').html(`Showing page ${pagination.current_page} of ${pagination.last_page} (${pagination.total} total)`);

                let html = '';
                if (pagination.current_page > 1) {
                    html += `<li class="page-item"><a class="page-link" href="#" onclick="changePage(${pagination.current_page - 1}); return false;">Previous</a></li>`;
                }

                for (let i = 1; i <= pagination.last_page; i++) {
                    if (i === pagination.current_page) {
                        html += `<li class="page-item active"><span class="page-link">${i}</span></li>`;
                    } else if (i === 1 || i === pagination.last_page || (i >= pagination.current_page - 2 && i <= pagination.current_page + 2)) {
                        html += `<li class="page-item"><a class="page-link" href="#" onclick="changePage(${i}); return false;">${i}</a></li>`;
                    }
                }

                if (pagination.current_page < pagination.last_page) {
                    html += `<li class="page-item"><a class="page-link" href="#" onclick="changePage(${pagination.current_page + 1}); return false;">Next</a></li>`;
                }

                $('#pagination-links').html(html);
            }

            function changePage(page) {
                currentPage = page;
                loadData();
            }

            function openCreateModal() {
                $('#form')[0].reset();
                $('#item-id').val('');
                $('#modalLabel').text('Create Product');
                $('#is_active').prop('checked', true);
                $('#is_c2c').prop('checked', false);
                var modal = new bootstrap.Modal(document.getElementById('formModal'));
                modal.show();
            }

            function edit(id) {
                $.ajax({
                    url: `{{ route('admin.products.index') }}/${id}`,
                    method: 'GET',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    },
                    success: function (response) {
                        if (response.success) {
                            const item = response.data;
                            $('#item-id').val(item.id);
                            $('#name').val(item.name);
                            $('#description').val(item.description);
                            $('#display_order').val(item.display_order);
                            $('#is_active').prop('checked', item.is_active);
                            $('#is_c2c').prop('checked', item.is_c2c);
                            $('#modalLabel').text('Edit Product');
                            var modal = new bootstrap.Modal(document.getElementById('formModal'));
                            modal.show();
                        }
                    },
                    error: function () {
                        showNotify('Error loading data', 'danger');
                    }
                });
            }

            function manageDocuments(id) {
                $('#doc-product-id').val(id);
                $('#doc-list').html('<tr><td colspan="3" class="text-center">Loading...</td></tr>');
                $('#docModal').modal('show');
                fetchDocuments(id);
            }

            function fetchDocuments(productId) {
                $.ajax({
                    url: `{{ route('admin.products.index') }}/${productId}`,
                    method: 'GET',
                    success: function (response) {
                        if (response.success) {
                            const docs = response.data.documents;
                            renderDocList(docs);
                        }
                    }
                });
            }

            function renderDocList(docs) {
                let html = '';
                if (docs.length === 0) {
                    html = '<tr><td colspan="3" class="text-center">No documents uploaded yet</td></tr>';
                } else {
                    docs.forEach(function (doc) {
                        html += `<tr>
                                                                                                                    <td>${doc.title}</td>
                                                                                                                    <td><small>${doc.formatted_file_size}</small></td>
                                                                                                                    <td>
                                                                                                                        <div class="btn-group btn-group-xs">
                                                                                                                    <a href="{{ route('admin.products.index') }}/documents/${doc.id}/view" target="_blank" class="tc-action btn btn-info btn-xs" title="View" aria-label="View" data-action="view"><i class="fa-solid fa-eye" aria-hidden="true"></i></a>
                                                                                                                            <button class="tc-action btn btn-danger btn-xs" onclick="deleteDoc(${doc.product_id}, ${doc.id})" title="Delete" aria-label="Delete" data-action="delete"><i class="fa-solid fa-trash-can" aria-hidden="true"></i></button>
                                                                                                                        </div>
                                                                                                                    </td>
                                                                                                                </tr>`;
                    });
                }
                $('#doc-list').html(html);
            }

            function uploadDoc(e) {
                e.preventDefault();
                const productId = $('#doc-product-id').val();
                const formData = new FormData($('#doc-form')[0]);

                $.ajax({
                    url: `{{ route('admin.products.index') }}/${productId}/documents`,
                    method: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function (response) {
                        if (response.success) {
                            showNotify(response.message, 'success');
                            $('#doc-form')[0].reset();
                            fetchDocuments(productId);
                        }
                    },
                    error: function (xhr) {
                        showNotify(xhr.responseJSON?.message || 'Error uploading file', 'danger');
                    }
                });
            }

            function deleteDoc(productId, docId) {
                if (confirm('Are you sure you want to delete this document?')) {
                    $.ajax({
                        url: `{{ route('admin.products.index') }}/${productId}/documents/${docId}`,
                        method: 'DELETE',
                        success: function (response) {
                            if (response.success) {
                                showNotify(response.message, 'success');
                                fetchDocuments(productId);
                            }
                        }
                    });
                }
            }

            function save() {
                const id = $('#item-id').val();
                const isEdit = id !== '';

                const formData = {
                    name: $('#name').val(),
                    description: $('#description').val(),
                    display_order: $('#display_order').val(),
                    is_active: $('#is_active').is(':checked') ? 1 : 0,
                    is_c2c: $('#is_c2c').is(':checked') ? 1 : 0,
                };

                const url = isEdit ? `{{ route('admin.products.index') }}/${id}` : '{{ route("admin.products.store") }}';
                const method = isEdit ? 'PUT' : 'POST';

                $.ajax({
                    url: url,
                    method: method,
                    data: formData,
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    success: function (response) {
                        if (response.success) {
                            showNotify(response.message, 'success');
                            $('#formModal').modal('hide');
                            loadData();
                        }
                    },
                    error: function (xhr) {
                        const errors = xhr.responseJSON?.errors;
                        if (errors) {
                            let errorMsg = Object.values(errors).flat().join(', ');
                            showNotify(errorMsg, 'danger');
                        } else {
                            showNotify('Error saving data', 'danger');
                        }
                    }
                });
            }

            function deleteItem(id) {
                if (confirm('Are you sure you want to delete this product?')) {
                    $.ajax({
                        url: `{{ route('admin.products.index') }}/${id}`,
                        method: 'DELETE',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                        },
                        success: function (response) {
                            if (response.success) {
                                showNotify(response.message, 'success');
                                loadData();
                            }
                        },
                        error: function (xhr) {
                            showNotify(xhr.responseJSON?.message || 'Error deleting', 'danger');
                        }
                    });
                }
            }

            function toggleStatus(id) {
                $.ajax({
                    url: `{{ route('admin.products.index') }}/${id}/toggle`,
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    success: function (response) {
                        if (response.success) {
                            showNotify(response.message, 'success');
                            loadData();
                        }
                    },
                    error: function () {
                        showNotify('Error updating status', 'danger');
                    }
                });
            }

            function debounce(func, wait) {
                let timeout;
                return function executedFunction(...args) {
                    const later = () => {
                        clearTimeout(timeout);
                        func(...args);
                    };
                    clearTimeout(timeout);
                    timeout = setTimeout(later, wait);
                };
            }
        </script>
    @endpush
@endsection