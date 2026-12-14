@extends('layouts.master')

@section('main_content')
    <div class="container-fluid">
        <div class="page-title">
            <div class="row">
                <div class="col-6">
                    <h3>Follow-Up Efficiency</h3>
                </div>
                <div class="col-6">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}"><i data-feather="home"></i></a>
                        </li>
                        <li class="breadcrumb-item">Reports</li>
                        <li class="breadcrumb-item active">Follow-Up Efficiency</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <div class="container-fluid">
        <div class="card">
            <div class="card-header pb-0">
                <div class="d-flex justify-content-between">
                    <h5>Follow-Up Efficiency & Completion Analysis</h5>
                    <div>
                        <button class="btn btn-success btn-sm" onclick="exportReport('excel')"><i
                                class="fa fa-file-excel"></i> Excel</button>
                        <button class="btn btn-danger btn-sm" onclick="exportReport('pdf')"><i class="fa fa-file-pdf"></i>
                            PDF</button>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-4"><input type="date" class="form-control" id="date-from"
                            value="{{ now()->subDays(30)->format('Y-m-d') }}"></div>
                    <div class="col-md-4"><input type="date" class="form-control" id="date-to"
                            value="{{ now()->format('Y-m-d') }}"></div>
                    <div class="col-md-4"><button class="btn btn-primary w-100" onclick="loadReport()"><i
                                class="fa fa-search"></i> Generate</button></div>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>User</th>
                                <th>Total</th>
                                <th>Completed</th>
                                <th>Pending</th>
                                <th>Overdue</th>
                                <th>Completion Rate</th>
                                <th>Avg Time (hrs)</th>
                                <th>Performance</th>
                            </tr>
                        </thead>
                        <tbody id="report-tbody">
                            <tr>
                                <td colspan="8" class="text-center py-4"><span class="spinner-border"></span> Loading...
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            $(document).ready(function () { loadReport(); });

            function loadReport() {
                $.ajax({
                    url: '{{ route("admin.reports.follow-up-efficiency") }}',
                    data: { date_from: $('#date-from').val(), date_to: $('#date-to').val() },
                    success: function (r) {
                        if (r.success) {
                            let html = '';
                            r.data.forEach(function (u) {
                                const rateClass = u.completion_rate >= 80 ? 'success' : u.completion_rate >= 60 ? 'warning' : 'danger';
                                html += `<tr>
                                <td><strong>${u.user}</strong></td>
                                <td>${u.total_follow_ups}</td>
                                <td><span class="badge badge-success">${u.completed}</span></td>
                                <td><span class="badge badge-warning">${u.pending}</span></td>
                                <td><span class="badge badge-danger">${u.overdue}</span></td>
                                <td>
                                    <div class="progress" style="height: 25px;">
                                        <div class="progress-bar bg-${rateClass}" style="width: ${u.completion_rate}%">
                                            <strong>${u.completion_rate}%</strong>
                                        </div>
                                    </div>
                                </td>
                                <td>${u.avg_completion_time}</td>
                                <td><span class="badge badge-${rateClass}">${u.completion_rate >= 80 ? 'Excellent' : u.completion_rate >= 60 ? 'Good' : 'Needs Improvement'}</span></td>
                            </tr>`;
                            });
                            $('#report-tbody').html(html || '<tr><td colspan="8" class="text-center">No data</td></tr>');
                        }
                    }
                });
            }

            function exportReport(format) {
                const url = format === 'excel' ? '{{ route("admin.reports.export.excel") }}' : '{{ route("admin.reports.export.pdf") }}';
                const params = new URLSearchParams({
                    type: 'follow-up-efficiency',
                    date_from: $('#date-from').val(),
                    date_to: $('#date-to').val()
                });
                window.location.href = `${url}?${params.toString()}`;
            }
        </script>
    @endpush
@endsection