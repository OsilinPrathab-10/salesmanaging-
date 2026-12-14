@extends('layouts.master')

@section('main_content')
    {{-- Page Title / Breadcrumb --}}
    <div class="container-fluid">
        <div class="page-title">
            <div class="row">
                <div class="col-6">
                    <h3>WhatsApp Message History</h3>
                </div>
                <div class="col-6">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}"><i data-feather="home"></i></a>
                        </li>
                        <li class="breadcrumb-item"><a href="{{ route('admin.whatsapp.index') }}">WhatsApp</a></li>
                        <li class="breadcrumb-item active">Message History</li>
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
                            <h5 class="mb-0"><i class="fa fa-history me-2 text-primary"></i>Message History</h5>
                            <a href="{{ route('admin.whatsapp.index') }}" class="btn btn-outline-secondary btn-sm">
                                <i class="fa fa-arrow-left me-1"></i> Back
                            </a>
                        </div>
                    </div>
                    <div class="card-body">

                        {{-- Filters --}}
                        <form method="GET" action="{{ route('admin.whatsapp.messages') }}" class="mb-4">
                            <div class="row g-2">
                                <div class="col-md-3">
                                    <select name="status" class="form-select form-select-sm">
                                        <option value="">All Statuses</option>
                                        <option value="sent" {{ request('status') == 'sent' ? 'selected' : '' }}>Sent</option>
                                        <option value="delivered" {{ request('status') == 'delivered' ? 'selected' : '' }}>
                                            Delivered</option>
                                        <option value="read" {{ request('status') == 'read' ? 'selected' : '' }}>Read</option>
                                        <option value="failed" {{ request('status') == 'failed' ? 'selected' : '' }}>Failed
                                        </option>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <select name="template" class="form-select form-select-sm">
                                        <option value="">All Templates</option>
                                        @foreach($templates as $tpl)
                                            <option value="{{ $tpl }}" {{ request('template') == $tpl ? 'selected' : '' }}>
                                                {{ $tpl }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <input type="date" name="date_from" class="form-control form-control-sm"
                                        value="{{ request('date_from') }}" placeholder="From date">
                                </div>
                                <div class="col-md-2">
                                    <input type="date" name="date_to" class="form-control form-control-sm"
                                        value="{{ request('date_to') }}" placeholder="To date">
                                </div>
                                <div class="col-md-2 d-flex gap-1">
                                    <button type="submit" class="btn btn-primary btn-sm flex-fill">
                                        <i class="fa fa-search"></i> Filter
                                    </button>
                                    <a href="{{ route('admin.whatsapp.messages') }}" class="btn btn-secondary btn-sm">
                                        <i class="fa fa-times"></i>
                                    </a>
                                </div>
                            </div>
                        </form>

                        {{-- Results count --}}
                        <p class="text-muted small mb-2">
                            Showing {{ $messages->firstItem() ?? 0 }}–{{ $messages->lastItem() ?? 0 }}
                            of {{ $messages->total() }} messages
                        </p>

                        {{-- Table --}}
                        <div class="table-responsive">
                            <table class="table table-hover table-sm">
                                <thead class="table-light">
                                    <tr>
                                        <th>#</th>
                                        <th>Lead</th>
                                        <th>Template</th>
                                        <th>Type</th>
                                        <th>Status</th>
                                        <th>Delivery</th>
                                        <th>Sent By</th>
                                        <th>Date</th>
                                        <th>Error</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($messages as $msg)
                                        <tr>
                                            <td class="text-muted small">{{ $msg->id }}</td>
                                            <td>
                                                @if($msg->lead)
                                                    <a href="{{ route('admin.leads.show', $msg->lead_id) }}"
                                                        class="text-decoration-none">
                                                        <strong>{{ $msg->lead->full_name }}</strong>
                                                    </a>
                                                    <br><small class="text-muted">{{ $msg->lead->phone }}</small>
                                                @else
                                                    <span class="text-muted">—</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if($msg->template_name)
                                                    <code class="small">{{ $msg->template_name }}</code>
                                                @else
                                                    <span class="text-muted">—</span>
                                                @endif
                                            </td>
                                            <td>
                                                <span class="badge badge-secondary">{{ $msg->message_type }}</span>
                                            </td>
                                            <td>
                                                @php
                                                    $statusMap = [
                                                        'sent' => 'badge-primary',
                                                        'delivered' => 'badge-success',
                                                        'read' => 'badge-info',
                                                        'failed' => 'badge-danger',
                                                    ];
                                                    $sc = $statusMap[$msg->status] ?? 'badge-secondary';
                                                @endphp
                                                <span class="badge {{ $sc }}">{{ ucfirst($msg->status) }}</span>
                                            </td>
                                            <td>
                                                @if($msg->delivery_status)
                                                    @php
                                                        $dc = $statusMap[$msg->delivery_status] ?? 'badge-secondary';
                                                    @endphp
                                                    <span class="badge {{ $dc }}">{{ ucfirst($msg->delivery_status) }}</span>
                                                @else
                                                    <span class="text-muted">—</span>
                                                @endif
                                            </td>
                                            <td>
                                                <small>{{ $msg->user->name ?? '—' }}</small>
                                            </td>
                                            <td>
                                                <small class="text-muted">
                                                    {{ $msg->created_at->format('d M Y') }}<br>
                                                    {{ $msg->created_at->format('h:i A') }}
                                                </small>
                                            </td>
                                            <td>
                                                @if($msg->error_message)
                                                    <span class="text-danger small" title="{{ $msg->error_message }}"
                                                        data-bs-toggle="tooltip">
                                                        <i class="fa fa-exclamation-circle"></i>
                                                        {{ Str::limit($msg->error_message, 30) }}
                                                    </span>
                                                @else
                                                    <span class="text-muted">—</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="9" class="text-center py-5 text-muted">
                                                <i class="fa fa-inbox fa-3x d-block mb-2 opacity-50"></i>
                                                No messages found
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        {{-- Pagination --}}
                        <div class="d-flex justify-content-between align-items-center mt-3">
                            <div class="text-muted small">
                                Page {{ $messages->currentPage() }} of {{ $messages->lastPage() }}
                            </div>
                            {{ $messages->appends(request()->query())->links('pagination::bootstrap-5') }}
                        </div>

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
    <script>
        $(document).ready(function () {
            // Enable tooltips
            $('[data-bs-toggle="tooltip"]').tooltip();
        });
    </script>
@endpush