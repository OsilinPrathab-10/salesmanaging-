@extends('layouts.master')

@section('title', 'Sales Performance')

@section('main_content')
    <div class="container-fluid">
        <div class="page-title">
            <div class="row">
                <div class="col-6">
                    <h3>Sales Team Performance</h3>
                </div>
                <div class="col-6">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}"> <i
                                    data-feather="home"></i></a></li>
                        <li class="breadcrumb-item">Sales Team</li>
                        <li class="breadcrumb-item active">Performance</li>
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
                        <h5>Performance Metrics</h5>
                    </div>
                    <div class="card-body">
                        <!-- Filters -->
                        <div class="row mb-4">
                            <div class="col-md-3 mb-2">
                                <label class="form-label">From Date</label>
                                <input type="date" class="form-control form-control-sm" id="date-from"
                                    value="{{ now()->subDays(30)->format('Y-m-d') }}">
                            </div>
                            <div class="col-md-3 mb-2">
                                <label class="form-label">To Date</label>
                                <input type="date" class="form-control form-control-sm" id="date-to"
                                    value="{{ now()->format('Y-m-d') }}">
                            </div>
                            <div class="col-md-3 mb-2">
                                <label class="form-label">Team Member</label>
                                <select class="form-select form-select-sm" id="filter-user">
                                    <option value="">All Team Members</option>
                                    @foreach(\App\Models\User::role(['Sales Executive', 'Team Lead', 'Manager'])->where('is_active', true)->get() as $u)
                                        <option value="{{ $u->id }}">{{ $u->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3 mb-2 d-flex align-items-end">
                                <button class="btn btn-primary btn-sm w-100" id="apply-filters">
                                    <i class="fa fa-filter"></i> Apply Filters
                                </button>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table display table-hover" id="basic-1">
                                <thead>
                                    <tr>
                                        <th>User</th>
                                        <th>Assigned Leads</th>
                                        <th>Conversions</th>
                                        <th>Conversion Rate</th>
                                        <th>Total Value</th>
                                        <th>Rating</th>
                                    </tr>
                                </thead>
                                <tbody id="performance-table-body">
                                    @include('admin.users.partials.performance-table')
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            $(document).ready(function () {
                $('#apply-filters').on('click', function () {
                    fetchPerformance();
                });
            });

            function fetchPerformance() {
                let data = {
                    date_from: $('#date-from').val(),
                    date_to: $('#date-to').val(),
                    user_id: $('#filter-user').val()
                };

                $.ajax({
                    url: "{{ route('admin.users.performance') }}",
                    type: "GET",
                    data: data,
                    beforeSend: function () {
                        $('#performance-table-body').html('<tr><td colspan="6" class="text-center"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div></td></tr>');
                    },
                    success: function (response) {
                        $('#performance-table-body').html(response.html);
                    },
                    error: function (xhr) {
                        console.error(xhr);
                        // showNotify('Error loading performance data', 'danger');
                    }
                });
            }
        </script>
    @endpush
@endsection