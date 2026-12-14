@extends('layouts.master')

@section('title', 'Revenue Management')

@section('main_content')
    <div class="container-fluid">
        <div class="page-title">
            <div class="row">
                <div class="col-6">
                    <h3>Revenue Management</h3>
                </div>
                <div class="col-6">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}"> <i
                                    data-feather="home"></i></a></li>
                        <li class="breadcrumb-item">Sales</li>
                        <li class="breadcrumb-item active">Revenue</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <div class="container-fluid">
        <div class="row">
            <!-- Summary Cards -->
            <div class="col-sm-6 col-xl-4 col-lg-6">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between">
                            <div class="flex-grow-1">
                                <h6 class="f-w-500 mb-2">Pending Requests</h6>
                                <h3 class="mb-0">{{ $pendingCount }}</h3>
                            </div>
                            <div class="flex-shrink-0">
                                <div class="icon-box bg-warning">
                                    <i data-feather="clock" class="text-white"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-4 col-lg-6">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between">
                            <div class="flex-grow-1">
                                <h6 class="f-w-500 mb-2">Approved Revenue</h6>
                                <h3 class="mb-0">{{ $approvedCount }}</h3>
                            </div>
                            <div class="flex-shrink-0">
                                <div class="icon-box bg-success">
                                    <i data-feather="check-circle" class="text-white"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-4 col-lg-6">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between">
                            <div class="flex-grow-1">
                                <h6 class="f-w-500 mb-2">Total Processed</h6>
                                <h3 class="mb-0">₹{{ number_format($totalApprovedAmount, 2) }}</h3>
                            </div>
                            <div class="flex-shrink-0">
                                <div class="icon-box bg-info">
                                    <i data-feather="dollar-sign" class="text-white"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filter -->
            <div class="col-sm-12">
                <div class="card">
                    <div class="card-header pb-0">
                        <h5>Revenue Requests</h5>
                    </div>
                    <div class="card-body">
                        <!-- Filters -->
                        <div class="row mb-3 justify-content-end">
                            <div class="col-md-3">
                                <form id="filter-form">
                                    <select name="status" id="status-filter" class="form-select form-select-sm">
                                        <option value="pending" {{ $status == 'pending' ? 'selected' : '' }}>Pending Only
                                        </option>
                                        <option value="approved" {{ $status == 'approved' ? 'selected' : '' }}>Approved
                                        </option>
                                        <option value="rejected" {{ $status == 'rejected' ? 'selected' : '' }}>Rejected
                                        </option>
                                        <option value="all" {{ $status == 'all' ? 'selected' : '' }}>All Requests</option>
                                    </select>
                                </form>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table display table-hover" id="basic-1">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Lead</th>
                                        <th>Product</th>
                                        <th>Submitted By</th>
                                        <th>Proposed</th>
                                        <th>Final</th>
                                        <th>Status</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody id="revenue-table-body">
                                    @include('admin.revenues.partials.table')
                                </tbody>
                            </table>
                        </div>
                        <div class="mt-3" id="pagination-container">
                            {{ $revenues->links() }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Modals placed outside the table for better z-index handling --}}
    {{-- Since we load modals dynamically via AJAX now, we remove the static loop here to prevent ID conflicts --}}
    {{-- The modals are now part of the partial view itself which is incorrect as they would be duplicated on append but
    since we replace body it might work, --}}
    {{-- HOWEVER, standard practice is to separate modals or use a single modal and update content. --}}
    {{-- For THIS specific quick refactor, keeping modals in the table row/partial is the "easiest" path given the current
    structure, --}}
    {{-- but we must ensure we don't duplicate IDs. The partial handles this. --}}
    {{-- So we REMOVE the loop at the bottom of the main file. --}}

    <!-- Generic Approve Modal -->
    <div class="modal fade" id="approveModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Approve Revenue</h5>
                    <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="approveForm" action="" method="POST">
                    @csrf
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Proposed Amount</label>
                            <input class="form-control" type="text" id="proposedAmount" readonly>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Final Amount (Edit if needed)</label>
                            <input class="form-control" type="number" name="final_amount" id="finalAmount" step="0.01"
                                required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Remarks (Optional)</label>
                            <textarea class="form-control" name="remarks" rows="2"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button class="btn btn-secondary" type="button" data-bs-dismiss="modal">Close</button>
                        <button class="btn btn-primary" type="submit">Approve</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Generic Reject Modal -->
    <div class="modal fade" id="rejectModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Reject Revenue</h5>
                    <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="rejectForm" action="" method="POST">
                    @csrf
                    <div class="modal-body">
                        <p>Are you sure you want to reject this revenue request?</p>
                        <div class="mb-3">
                            <label class="form-label">Reason for Rejection *</label>
                            <textarea class="form-control" name="remarks" rows="3" required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button class="btn btn-secondary" type="button" data-bs-dismiss="modal">Close</button>
                        <button class="btn btn-danger" type="submit">Reject</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Revenue Modal -->
    <div class="modal fade" id="editRevenueModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Revenue Record</h5>
                    <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="editRevenueForm" action="" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Final Amount</label>
                            <input class="form-control" type="number" name="final_amount" id="editFinalAmount" step="0.01"
                                required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Remarks</label>
                            <textarea class="form-control" name="remarks" id="editRemarks" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button class="btn btn-secondary" type="button" data-bs-dismiss="modal">Close</button>
                        <button class="btn btn-primary" type="submit">Update Revenue</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            $(document).ready(function () {
                // Filter handling
                $('#status-filter').on('change', function () {
                    let status = $(this).val();
                    fetchRevenues(status);
                });

                // Pagination handling
                $(document).on('click', '.pagination a', function (e) {
                    e.preventDefault();
                    let page = $(this).attr('href').split('page=')[1];
                    let status = $('#status-filter').val();
                    fetchRevenues(status, page);
                });

                // Open Approve Modal
                $(document).on('click', '.btn-approve', function () {
                    let url = $(this).data('url');
                    let amount = $(this).data('amount');

                    $('#approveForm').attr('action', url);
                    $('#proposedAmount').val(amount);
                    $('#finalAmount').val(amount);
                    $('#approveModal').modal('show');
                });

                // Open Reject Modal
                $(document).on('click', '.btn-reject', function () {
                    let url = $(this).data('url');

                    $('#rejectForm').attr('action', url);
                    $('#rejectModal').modal('show');
                });

                // Open Edit Modal
                $(document).on('click', '.btn-edit-revenue', function () {
                    let url = $(this).data('url');
                    let amount = $(this).data('amount');
                    let remarks = $(this).data('remarks');

                    $('#editRevenueForm').attr('action', url);
                    $('#editFinalAmount').val(amount);
                    $('#editRemarks').val(remarks);
                    $('#editRevenueModal').modal('show');
                });
            });

            function fetchRevenues(status, page = 1) {
                $.ajax({
                    url: "{{ route('admin.revenues.index') }}",
                    type: "GET",
                    data: {
                        status: status,
                        page: page
                    },
                    beforeSend: function () {
                        $('#revenue-table-body').html('<tr><td colspan="8" class="text-center"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div></td></tr>');
                    },
                    success: function (response) {
                        $('#revenue-table-body').html(response.html);
                        $('#pagination-container').html(response.pagination);
                    },
                    error: function (xhr) {
                        console.error(xhr);
                        showNotify('Error loading filtered data', 'danger');
                    }
                });
            }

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

            @if(session('success'))
                showNotify('{{ session('success') }}', 'success');
            @endif

            @if(session('error'))
                showNotify('{{ session('error') }}', 'danger');
            @endif
        </script>
    @endpush
@endsection