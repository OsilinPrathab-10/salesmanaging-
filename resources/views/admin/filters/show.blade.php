@extends('layouts.master')

@section('main_content')
    <div class="container-fluid">
        <div class="page-title">
            <div class="row">
                <div class="col-6">
                    <h3>Filter Details</h3>
                </div>
                <div class="col-6">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}"><i data-feather="home"></i></a>
                        </li>
                        <li class="breadcrumb-item"><a href="{{ route('admin.filters.index') }}">Lead Filters</a></li>
                        <li class="breadcrumb-item active">{{ $filter->name }}</li>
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
                            <h5>{{ $filter->name }}</h5>
                            <div>
                                <a href="{{ route('admin.filters.edit', $filter->id) }}" class="tc-action btn btn-warning btn-sm" title="Edit" aria-label="Edit" data-action="edit"><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i></a>
                                <a href="{{ route('admin.filters.index') }}" class="btn btn-secondary btn-sm">
                                    <i class="fa fa-arrow-left"></i> Back
                                </a>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        <!-- Basic Information -->
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <h6 class="mb-3">Basic Information</h6>
                                <table class="table table-borderless">
                                    <tr>
                                        <td width="150"><strong>Name:</strong></td>
                                        <td>{{ $filter->name }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Description:</strong></td>
                                        <td>{{ $filter->description ?? 'N/A' }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Type:</strong></td>
                                        <td>
                                            @if($filter->is_global)
                                                <span class="badge badge-primary">Global</span>
                                                <small class="text-muted">(Available to all users)</small>
                                            @else
                                                <span class="badge badge-info">Personal</span>
                                                <small class="text-muted">(Only visible to creator)</small>
                                            @endif
                                        </td>
                                    </tr>
                                    <tr>
                                        <td><strong>Status:</strong></td>
                                        <td>
                                            @if($filter->is_active)
                                                <span class="badge badge-success">Active</span>
                                            @else
                                                <span class="badge badge-secondary">Inactive</span>
                                            @endif
                                        </td>
                                    </tr>
                                    <tr>
                                        <td><strong>Sort Order:</strong></td>
                                        <td>{{ $filter->sort_order }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Created By:</strong></td>
                                        <td>{{ $filter->creator ? $filter->creator->name : 'System' }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Created At:</strong></td>
                                        <td>{{ $filter->created_at->format('M d, Y H:i') }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Updated At:</strong></td>
                                        <td>{{ $filter->updated_at->format('M d, Y H:i') }}</td>
                                    </tr>
                                </table>
                            </div>
                            <div class="col-md-6">
                                <h6 class="mb-3">Filter Preview</h6>
                                <div class="alert alert-info">
                                    <h5 class="alert-heading">
                                        <i class="fa fa-filter"></i> Matching Leads
                                    </h5>
                                    <p class="mb-0">
                                        This filter will return <strong>{{ $previewCount }}</strong> lead(s)
                                    </p>
                                </div>

                                <div class="alert alert-light">
                                    <h6>Conditions Summary:</h6>
                                    <p class="mb-0">{{ $filter->getConditionsSummary() }}</p>
                                </div>
                            </div>
                        </div>

                        <hr>

                        <!-- Filter Conditions Details -->
                        <h6 class="mb-3">Filter Conditions</h6>
                        <div class="row">
                            <div class="col-md-12">
                                @php
                                    $conditions = $filter->filter_conditions;
                                @endphp

                                @if(empty($conditions))
                                    <div class="alert alert-warning">
                                        <i class="fa fa-exclamation-triangle"></i> No filter conditions defined
                                    </div>
                                @else
                                    <table class="table table-bordered">
                                        <thead class="table-light">
                                            <tr>
                                                <th width="200">Condition Type</th>
                                                <th>Value</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @if(isset($conditions['status']) && !empty($conditions['status']))
                                                <tr>
                                                    <td><strong>Lead Status</strong></td>
                                                    <td>
                                                        @foreach($conditions['status'] as $statusId)
                                                            <span class="badge badge-secondary">Status ID: {{ $statusId }}</span>
                                                        @endforeach
                                                    </td>
                                                </tr>
                                            @endif

                                            @if(isset($conditions['priority']) && !empty($conditions['priority']))
                                                <tr>
                                                    <td><strong>Priority</strong></td>
                                                    <td>
                                                        @foreach($conditions['priority'] as $priority)
                                                            <span
                                                                class="badge badge-{{ $priority === 'high' ? 'danger' : ($priority === 'medium' ? 'warning' : 'info') }}">
                                                                {{ ucfirst($priority) }}
                                                            </span>
                                                        @endforeach
                                                    </td>
                                                </tr>
                                            @endif

                                            @if(isset($conditions['source_platform']) && !empty($conditions['source_platform']))
                                                <tr>
                                                    <td><strong>Source Platform</strong></td>
                                                    <td>
                                                        @foreach($conditions['source_platform'] as $platform)
                                                            <span class="badge badge-primary">{{ ucfirst($platform) }}</span>
                                                        @endforeach
                                                    </td>
                                                </tr>
                                            @endif

                                            @if(isset($conditions['campaign_id']) && !empty($conditions['campaign_id']))
                                                <tr>
                                                    <td><strong>Campaigns</strong></td>
                                                    <td>
                                                        @foreach($conditions['campaign_id'] as $campaignId)
                                                            <span class="badge badge-info">Campaign ID: {{ $campaignId }}</span>
                                                        @endforeach
                                                    </td>
                                                </tr>
                                            @endif

                                            @if(isset($conditions['date_range']) && !empty($conditions['date_range']))
                                                <tr>
                                                    <td><strong>Date Range</strong></td>
                                                    <td>
                                                        <strong>Field:</strong>
                                                        {{ ucfirst(str_replace('_', ' ', $conditions['date_range']['field'] ?? 'N/A')) }}<br>
                                                        <strong>From:</strong> {{ $conditions['date_range']['start'] ?? 'N/A' }}<br>
                                                        <strong>To:</strong> {{ $conditions['date_range']['end'] ?? 'N/A' }}
                                                    </td>
                                                </tr>
                                            @endif

                                            @if(isset($conditions['city']) && !empty($conditions['city']))
                                                <tr>
                                                    <td><strong>City</strong></td>
                                                    <td>
                                                        @foreach($conditions['city'] as $city)
                                                            <span class="badge badge-secondary">{{ $city }}</span>
                                                        @endforeach
                                                    </td>
                                                </tr>
                                            @endif

                                            @if(isset($conditions['state']) && !empty($conditions['state']))
                                                <tr>
                                                    <td><strong>State</strong></td>
                                                    <td>
                                                        @foreach($conditions['state'] as $state)
                                                            <span class="badge badge-secondary">{{ $state }}</span>
                                                        @endforeach
                                                    </td>
                                                </tr>
                                            @endif

                                            @if(isset($conditions['country']) && !empty($conditions['country']))
                                                <tr>
                                                    <td><strong>Country</strong></td>
                                                    <td>
                                                        @foreach($conditions['country'] as $country)
                                                            <span class="badge badge-secondary">{{ $country }}</span>
                                                        @endforeach
                                                    </td>
                                                </tr>
                                            @endif

                                            @if(isset($conditions['has_follow_up']) && $conditions['has_follow_up'])
                                                <tr>
                                                    <td><strong>Has Follow-up</strong></td>
                                                    <td><span class="badge badge-success">Yes</span></td>
                                                </tr>
                                            @endif

                                            @if(isset($conditions['is_overdue']) && $conditions['is_overdue'])
                                                <tr>
                                                    <td><strong>Is Overdue</strong></td>
                                                    <td><span class="badge badge-danger">Yes (No follow-up in 48h)</span></td>
                                                </tr>
                                            @endif

                                            @if(isset($conditions['search']) && !empty($conditions['search']))
                                                <tr>
                                                    <td><strong>Text Search</strong></td>
                                                    <td><code>{{ $conditions['search'] }}</code></td>
                                                </tr>
                                            @endif
                                        </tbody>
                                    </table>
                                @endif
                            </div>
                        </div>

                        <!-- Raw JSON (for debugging) -->
                        <div class="mt-4">
                            <h6 class="mb-3">
                                <a data-bs-toggle="collapse" href="#rawJson" role="button" aria-expanded="false">
                                    <i class="fa fa-code"></i> View Raw JSON (Developer)
                                </a>
                            </h6>
                            <div class="collapse" id="rawJson">
                                <pre
                                    class="bg-light p-3 rounded"><code>{{ json_encode($filter->filter_conditions, JSON_PRETTY_PRINT) }}</code></pre>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection