@extends('layouts.master')

@section('main_content')
    <div class="container-fluid">
        <div class="page-title">
            <div class="row">
                <div class="col-6">
                    <h3>WhatsApp Analytics</h3>
                </div>
                <div class="col-6">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}"><i data-feather="home"></i></a>
                        </li>
                        <li class="breadcrumb-item"><a href="{{ route('admin.whatsapp.index') }}">WhatsApp</a></li>
                        <li class="breadcrumb-item active">Analytics</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <div class="container-fluid">

        {{-- Day Range Filter --}}
        <div class="row mb-3">
            <div class="col-12">
                <div class="card">
                    <div class="card-body py-2">
                        <div class="d-flex align-items-center gap-3 flex-wrap">
                            <span class="text-muted small fw-semibold">Time Range:</span>
                            @foreach([7, 14, 30, 60, 90] as $d)
                                <a href="{{ route('admin.whatsapp.analytics', ['days' => $d]) }}"
                                    class="btn btn-sm {{ $days == $d ? 'btn-primary' : 'btn-outline-secondary' }}">
                                    {{ $d }} Days
                                </a>
                            @endforeach
                            <a href="{{ route('admin.whatsapp.index') }}" class="btn btn-outline-secondary btn-sm ms-auto">
                                <i class="fa fa-arrow-left me-1"></i> Back
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Messages Per Day Chart --}}
        <div class="row">
            <div class="col-sm-12">
                <div class="card">
                    <div class="card-header pb-0">
                        <h5><i class="fa fa-line-chart me-2 text-primary"></i>Messages Per Day (Last {{ $days }} Days)</h5>
                    </div>
                    <div class="card-body">
                        @if($messagesPerDay->isEmpty())
                            <p class="text-muted text-center py-4">No message data for this period.</p>
                        @else
                            <canvas id="messagesPerDayChart" height="80"></canvas>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            {{-- Template Performance --}}
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header pb-0">
                        <h5><i class="fa fa-table me-2 text-success"></i>Template Performance</h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Template</th>
                                        <th class="text-center">Total</th>
                                        <th class="text-center">Delivered</th>
                                        <th class="text-center">Failed</th>
                                        <th>Delivery Rate</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($templatePerformance as $tpl)
                                        <tr>
                                            <td><code class="small">{{ $tpl->template_name }}</code></td>
                                            <td class="text-center">{{ number_format($tpl->total) }}</td>
                                            <td class="text-center text-success">{{ number_format($tpl->delivered) }}</td>
                                            <td class="text-center text-danger">{{ number_format($tpl->failed) }}</td>
                                            <td>
                                                <div class="d-flex align-items-center gap-2">
                                                    <div class="progress flex-fill" style="height:6px;">
                                                        <div class="progress-bar bg-success"
                                                            style="width:{{ $tpl->delivery_rate }}%"></div>
                                                    </div>
                                                    <small class="text-muted"
                                                        style="min-width:38px;">{{ $tpl->delivery_rate }}%</small>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="text-center py-4 text-muted">No template data for this period
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Hourly Distribution --}}
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header pb-0">
                        <h5><i class="fa fa-clock-o me-2 text-warning"></i>Hourly Distribution</h5>
                    </div>
                    <div class="card-body">
                        @if($hourlyDistribution->isEmpty())
                            <p class="text-muted text-center py-4">No data for this period.</p>
                        @else
                            <canvas id="hourlyChart" height="220"></canvas>
                        @endif
                    </div>
                </div>
            </div>
        </div>

    </div>
@endsection

@push('styles')
    <style>
        .table code {
            background: #f8f9fa;
            padding: 2px 6px;
            border-radius: 3px;
            font-size: .78rem;
        }
    </style>
@endpush

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <script>
        @if($messagesPerDay->isNotEmpty())
            // Messages Per Day Chart
            const mpd = @json($messagesPerDay);
            new Chart(document.getElementById('messagesPerDayChart'), {
                type: 'line',
                data: {
                    labels: mpd.map(r => r.date),
                    datasets: [{
                        label: 'Messages',
                        data: mpd.map(r => r.count),
                        borderColor: '#7366ff',
                        backgroundColor: 'rgba(115,102,255,0.1)',
                        borderWidth: 2,
                        pointRadius: 3,
                        fill: true,
                        tension: 0.4
                    }]
                },
                options: {
                    responsive: true,
                    plugins: { legend: { display: false } },
                    scales: {
                        y: { beginAtZero: true, ticks: { precision: 0 } }
                    }
                }
            });
        @endif

            @if($hourlyDistribution->isNotEmpty())
                // Hourly Distribution Chart
                const hd = @json($hourlyDistribution);
                const hourLabels = Array.from({ length: 24 }, (_, i) => {
                    const h = i % 12 || 12;
                    return h + (i < 12 ? ' AM' : ' PM');
                });
                const hourData = Array(24).fill(0);
                hd.forEach(r => { hourData[r.hour] = r.count; });

                new Chart(document.getElementById('hourlyChart'), {
                    type: 'bar',
                    data: {
                        labels: hourLabels,
                        datasets: [{
                            label: 'Messages',
                            data: hourData,
                            backgroundColor: 'rgba(83,203,148,0.7)',
                            borderColor: '#53cb94',
                            borderWidth: 1,
                            borderRadius: 3
                        }]
                    },
                    options: {
                        responsive: true,
                        plugins: { legend: { display: false } },
                        scales: {
                            y: { beginAtZero: true, ticks: { precision: 0 } }
                        }
                    }
                });
            @endif
    </script>
@endpush