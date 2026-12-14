@extends('layouts.master')

@section('main_content')
<div class="container-fluid">
    <div class="page-title">
        <div class="row">
            <div class="col-6">
                <h3>SLA Dashboard</h3>
            </div>
            <div class="col-6">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}"><i data-feather="home"></i></a></li>
                    <li class="breadcrumb-item">SLA</li>
                    <li class="breadcrumb-item active">Dashboard</li>
                </ol>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
    <!-- Stats Cards -->
    <div class="row">
        <div class="col-xl-3 col-md-6">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted">Compliance Rate</h6>
                            <h3 class="mb-0">{{ number_format($stats['compliance_rate'], 1) }}%</h3>
                        </div>
                        <div class="icon-box bg-success">
                            <i class="fa fa-check-circle fa-2x text-white"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted">Open Violations</h6>
                            <h3 class="mb-0">{{ $stats['open_violations'] }}</h3>
                        </div>
                        <div class="icon-box bg-warning">
                            <i class="fa fa-exclamation-triangle fa-2x text-white"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted">Escalated</h6>
                            <h3 class="mb-0">{{ $stats['escalated_violations'] }}</h3>
                        </div>
                        <div class="icon-box bg-danger">
                            <i class="fa fa-arrow-up fa-2x text-white"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted">Leads at Risk</h6>
                            <h3 class="mb-0">{{ $stats['leads_at_risk_count'] }}</h3>
                        </div>
                        <div class="icon-box bg-info">
                            <i class="fa fa-clock fa-2x text-white"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Violations by Type -->
        <div class="col-xl-6">
            <div class="card">
                <div class="card-header">
                    <h5>Violations by Type</h5>
                </div>
                <div class="card-body">
                    <canvas id="violationsByTypeChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Compliance Gauge -->
        <div class="col-xl-6">
            <div class="card">
                <div class="card-header">
                    <h5>Overall Compliance</h5>
                </div>
                <div class="card-body text-center">
                    <div class="compliance-gauge">
                        <h1 class="display-1 {{ $stats['compliance_rate'] >= 80 ? 'text-success' : ($stats['compliance_rate'] >= 60 ? 'text-warning' : 'text-danger') }}">
                            {{ number_format($stats['compliance_rate'], 1) }}%
                        </h1>
                        <p class="text-muted">SLA Compliance Rate</p>
                    </div>
                    <div class="mt-4">
                        <div class="row">
                            <div class="col-4">
                                <h6>{{ $stats['total_violations'] }}</h6>
                                <small class="text-muted">Total Violations</small>
                            </div>
                            <div class="col-4">
                                <h6>{{ $stats['resolved_violations'] }}</h6>
                                <small class="text-muted">Resolved</small>
                            </div>
                            <div class="col-4">
                                <h6>{{ $stats['open_violations'] + $stats['escalated_violations'] }}</h6>
                                <small class="text-muted">Pending</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Leads at Risk -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5>Leads at Risk (Approaching SLA Deadline)</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Lead ID</th>
                                    <th>Name</th>
                                    <th>Phone</th>
                                    <th>Campaign</th>
                                    <th>Assigned To</th>
                                    <th>Created</th>
                                    <th>Time Remaining</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($leadsAtRisk as $lead)
                                    @php
                                        $sla = $lead->getSlaConfiguration();
                                        $hoursRemaining = $sla ? ($sla->first_contact_hours - $lead->getTimeSinceCreation()) : 0;
                                    @endphp
                                    <tr>
                                        <td>{{ $lead->id }}</td>
                                        <td>{{ $lead->full_name }}</td>
                                        <td>{{ $lead->phone }}</td>
                                        <td>{{ $lead->campaign_name }}</td>
                                        <td>{{ $lead->assignedUser?->name ?? 'Unassigned' }}</td>
                                        <td>{{ $lead->created_at->format('Y-m-d H:i') }}</td>
                                        <td>
                                            <span class="badge badge-warning">{{ $hoursRemaining }}h remaining</span>
                                        </td>
                                        <td>
                                            <a href="{{ route('admin.leads.show', $lead->id) }}" class="btn btn-sm btn-primary">
                                                View Lead
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="text-center py-4">No leads at risk</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    // Violations by Type Chart
    const violationsByType = @json($stats['violations_by_type']);
    const labels = violationsByType.map(v => v.violation_type.replace('_', ' ').toUpperCase());
    const data = violationsByType.map(v => v.count);

    new Chart(document.getElementById('violationsByTypeChart'), {
        type: 'pie',
        data: {
            labels: labels,
            datasets: [{
                data: data,
                backgroundColor: ['#FF6384', '#36A2EB', '#FFCE56']
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });
</script>
@endpush

<style>
.icon-box {
    width: 60px;
    height: 60px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 10px;
}

.compliance-gauge {
    padding: 40px 0;
}
</style>
@endsection
