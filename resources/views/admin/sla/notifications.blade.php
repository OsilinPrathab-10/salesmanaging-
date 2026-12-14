@extends('layouts.master')

@section('main_content')
<div class="container-fluid">
    <div class="page-title">
        <div class="row">
            <div class="col-6">
                <h3>SLA Alerts</h3>
                <p class="text-muted small mb-0">Review leads that have breached their pipeline stage SLA.</p>
            </div>
            <div class="col-6">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}"><i data-feather="home"></i></a></li>
                    <li class="breadcrumb-item"><a href="#">SLA</a></li>
                    <li class="breadcrumb-item active">Alerts</li>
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
                    <h5><i class="fa fa-bell-o text-danger me-2"></i> Overdue Stage SLA Notifications</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover table-bordered">
                            <thead class="table-light">
                                <tr>
                                    <th>Date</th>
                                    <th>Lead Name</th>
                                    <th>Stage</th>
                                    <th class="text-center">Days in Stage</th>
                                    <th class="text-center">Target SLA</th>
                                    <th>Action Required</th>
                                    <th class="text-center">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($notifications as $notification)
                                    @php
                                        $data = $notification->data;
                                        $isUnread = $notification->read_at === null;
                                        $isManager = str_contains($data['body'] ?? '', '[Manager Alert]');
                                    @endphp
                                    <tr class="{{ $isUnread ? 'table-warning' : '' }}">
                                        <td>
                                            {{ $notification->created_at->format('M d, Y h:i A') }}
                                            @if($isUnread)
                                                <span class="badge bg-danger ms-1">New</span>
                                            @endif
                                        </td>
                                        <td>
                                            <strong>{{ $data['lead_name'] ?? 'Unknown Lead' }}</strong>
                                        </td>
                                        <td>
                                            <span class="badge bg-secondary">{{ $data['stage_name'] ?? 'Unknown' }}</span>
                                        </td>
                                        <td class="text-center text-danger fw-bold">
                                            {{ $data['days_in_stage'] ?? '0' }} days
                                        </td>
                                        <td class="text-center text-success">
                                            {{ $data['target_days'] ?? '0' }} days
                                        </td>
                                        <td>
                                            @if($isManager)
                                                <span class="badge bg-dark mb-1">Manager CC</span><br>
                                            @endif
                                            <small class="text-muted">{{ $data['body'] ?? 'Lead is overdue.' }}</small>
                                        </td>
                                        <td class="text-center">
                                            @if(isset($data['lead_id']))
                                                <a href="{{ route('admin.leads.index', ['openLead' => $data['lead_id']]) }}" class="btn btn-sm btn-primary py-1 px-2">
                                                    View Lead
                                                </a>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center py-4 text-muted">
                                            <i class="fa fa-check-circle fs-3 text-success mb-2 d-block"></i>
                                            No SLA alerts found. All leads are within their targets!
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    
                    <div class="mt-4 d-flex justify-content-center">
                        {{ $notifications->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    // Mark notifications as read when visiting this page
    $(document).ready(function() {
        $.post('{{ route('admin.sla.stage.notifications.mark-read') }}', {
            _token: '{{ csrf_token() }}'
        }).fail(function() {
            // Ignore if endpoint doesn't support specific type yet
        });
    });
</script>
@endpush
@endsection
