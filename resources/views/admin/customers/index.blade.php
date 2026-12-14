@extends('layouts.master')

@section('title', 'Customer Management')

@section('main_content')
    <div class="container-fluid">
        <div class="page-title">
            <div class="row">
                <div class="col-6">
                    <h3>Customer Management</h3>
                </div>
                <div class="col-6">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}"> <i
                                    data-feather="home"></i></a></li>
                        <li class="breadcrumb-item active">Customers</li>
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
                        <h5>All Customers</h5>
                    </div>
                    <div class="card-body">
                        <!-- Filters -->
                        <div class="row mb-4">
                            <div class="col-md-3 mb-2">
                                <label class="form-label">Product</label>
                                <select id="filter-product" class="form-select form-select-sm">
                                    <option value="">All Products</option>
                                    @foreach($products as $product)
                                        <option value="{{ $product->id }}">{{ $product->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3 mb-2">
                                <label class="form-label">City</label>
                                <select id="filter-city" class="form-select form-select-sm">
                                    <option value="">All Cities</option>
                                    @foreach($cities as $city)
                                        <option value="{{ $city }}">{{ $city }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3 mb-2">
                                <label class="form-label">State</label>
                                <select id="filter-state" class="form-select form-select-sm">
                                    <option value="">All States</option>
                                    @foreach($states as $state)
                                        <option value="{{ $state }}">{{ $state }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3 mb-2">
                                <label class="form-label">Search</label>
                                <input type="text" id="filter-search" class="form-control form-control-sm"
                                    placeholder="Name, Email, Phone...">
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table display table-hover" id="basic-1">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Customer</th>
                                        <th>Product</th>
                                        <th>Location</th>
                                        <th>Assigned To</th>
                                        <th>Status</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody id="customer-table-body">
                                    @include('admin.customers.partials.table')
                                </tbody>
                            </table>
                        </div>
                        <div class="mt-3" id="pagination-container">
                            {{ $customers->links() }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- View Customer Modal -->
    <div class="modal fade" id="viewCustomerModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Customer Details</h5>
                    <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="customer-details-content">
                    <div class="text-center py-5">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-secondary" type="button" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            $(document).ready(function () {
                // Filters
                $('#filter-product, #filter-city, #filter-state').on('change', function () {
                    fetchCustomers();
                });

                let debounceTimer;
                $('#filter-search').on('keyup', function () {
                    clearTimeout(debounceTimer);
                    debounceTimer = setTimeout(fetchCustomers, 500);
                });

                // Pagination
                $(document).on('click', '.pagination a', function (e) {
                    e.preventDefault();
                    let page = $(this).attr('href').split('page=')[1];
                    fetchCustomers(page);
                });

                // View Modal
                $(document).on('click', '.btn-view-customer', function () {
                    let url = $(this).data('url');
                    $('#viewCustomerModal').modal('show');

                    // Show spinner
                    $('#customer-details-content').html('<div class="text-center py-5"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div></div>');

                    $.ajax({
                        url: url,
                        type: 'GET',
                        success: function (response) {
                            $('#customer-details-content').html(response.html);
                        },
                        error: function () {
                            $('#customer-details-content').html('<div class="text-center text-danger py-4">Error loading details</div>');
                        }
                    });
                });
            });

            function fetchCustomers(page = 1) {
                let data = {
                    page: page,
                    product_id: $('#filter-product').val(),
                    city: $('#filter-city').val(),
                    state: $('#filter-state').val(),
                    search: $('#filter-search').val()
                };

                $.ajax({
                    url: "{{ route('admin.customers.index') }}",
                    type: "GET",
                    data: data,
                    beforeSend: function () {
                        $('#customer-table-body').html('<tr><td colspan="7" class="text-center"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div></td></tr>');
                    },
                    success: function (response) {
                        $('#customer-table-body').html(response.html);
                        $('#pagination-container').html(response.pagination);
                    },
                    error: function (xhr) {
                        console.error(xhr);
                        // Optional: showNotify('Error loading data', 'danger');
                    }
                });
            }
        </script>
    @endpush
@endsection