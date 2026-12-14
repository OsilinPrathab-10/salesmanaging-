@extends('layouts.master')

@section('main_content')
    <div class="container-fluid">
        <div class="page-title">
            <div class="row">
                <div class="col-6">
                    <h3>Create Filter</h3>
                </div>
                <div class="col-6">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}"><i data-feather="home"></i></a>
                        </li>
                        <li class="breadcrumb-item"><a href="{{ route('admin.filters.index') }}">Lead Filters</a></li>
                        <li class="breadcrumb-item active">Create</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    @push('styles')
        <style>
            .select2-container--default .select2-selection--multiple {
                border: 1px solid #ced4da !important;
                border-radius: 6px !important;
                min-height: 38px !important;
                background-color: #fff !important;
            }

            .select2-container--default.select2-container--focus .select2-selection--multiple {
                border-color: #7366ff !important;
                outline: 0 !important;
                box-shadow: 0 0 0 0.25rem rgba(115, 102, 255, 0.25) !important;
            }

            .select2-container--default .select2-selection--multiple .select2-selection__choice {
                background-color: #7366ff !important;
                border: none !important;
                color: #fff !important;
                border-radius: 4px !important;
                margin-top: 6px !important;
                padding: 2px 10px !important;
                font-size: 12px !important;
                line-height: normal !important;
                display: flex !important;
                align-items: center !important;
                gap: 5px !important;
            }

            .select2-container--default .select2-selection--multiple .select2-selection__choice__remove {
                color: #fff !important;
                margin-right: 0 !important;
                border: none !important;
                font-weight: normal !important;
                order: 2 !important;
                padding: 0 !important;
            }

            .select2-container--default .select2-selection--multiple .select2-selection__choice__remove:hover {
                background-color: transparent !important;
                color: #fff !important;
            }

            .select2-container--default .select2-selection--multiple .select2-search__field {
                margin-top: 7px !important;
            }
        </style>
    @endpush

    <div class="container-fluid">
        <div class="row">
            <div class="col-sm-12">
                <div class="card">
                    <div class="card-header pb-0">
                        <h5>New Lead Filter</h5>
                    </div>
                    <div class="card-body">
                        <form action="{{ route('admin.filters.store') }}" method="POST" id="createFilterForm">
                            @csrf

                            <!-- Basic Info -->
                            <div class="row">
                                <div class="col-md-8">
                                    <div class="mb-3">
                                        <label class="form-label">Filter Name <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" name="name"
                                            value="{{ old('name') }}" required placeholder="e.g. Hot Leads – This Week">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label class="form-label">Sort Order</label>
                                        <input type="number" class="form-control" name="sort_order"
                                            value="{{ old('sort_order', 0) }}" min="0">
                                    </div>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Group Title <small class="text-muted">(Optional)</small></label>
                                <input type="text" class="form-control" name="group_title"
                                    value="{{ old('group_title') }}" maxlength="100"
                                    placeholder="e.g. My Filters">
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Description</label>
                                <textarea class="form-control" name="description"
                                    rows="2" placeholder="Brief description of what this filter shows…">{{ old('description') }}</textarea>
                            </div>

                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <div class="form-check">
                                        <input type="hidden" name="is_global" value="0">
                                        <input class="form-check-input" type="checkbox" name="is_global" id="is_global"
                                            value="1" {{ old('is_global') ? 'checked' : '' }}>
                                        <label class="form-check-label" for="is_global">
                                            <strong>Global Filter</strong> <small class="text-muted">(Available to all
                                                users)</small>
                                        </label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-check">
                                        <input type="hidden" name="is_active" value="0">
                                        <input class="form-check-input" type="checkbox" name="is_active" id="is_active"
                                            value="1" {{ old('is_active', true) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="is_active">Active</label>
                                    </div>
                                </div>
                            </div>

                            <hr>
                            <h6 class="mb-3">Filter Conditions</h6>

                            <div class="row">
                                <!-- Status Filter -->
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Lead Status</label>
                                    <select class="form-select select2-multi" name="conditions[status][]" multiple="multiple">
                                        @foreach($leadStatuses as $status)
                                            <option value="{{ $status->id }}" {{ in_array($status->id, old('conditions.status', [])) ? 'selected' : '' }}>
                                                {{ $status->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <!-- Campaign Filter -->
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Campaigns</label>
                                    <select class="form-select select2-multi" name="conditions[campaign_id][]" multiple="multiple">
                                        @foreach($campaigns as $campaign)
                                            <option value="{{ $campaign->id }}" {{ in_array($campaign->id, old('conditions.campaign_id', [])) ? 'selected' : '' }}>
                                                {{ $campaign->campaign_id }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="row">
                                <!-- Product Filter -->
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Products</label>
                                    <select class="form-select select2-multi" name="conditions[product_id][]" multiple="multiple">
                                        @foreach($products as $product)
                                            <option value="{{ $product->id }}"
                                                {{ in_array($product->id, old('conditions.product_id', [])) ? 'selected' : '' }}>
                                                {{ $product->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <!-- Priority Filter -->
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Priority</label>
                                    <div class="d-flex flex-wrap gap-2 mt-2">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="conditions[priority][]"
                                                value="high" id="priority_high"
                                                {{ in_array('high', old('conditions.priority', [])) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="priority_high">High</label>
                                        </div>
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="conditions[priority][]"
                                                value="medium" id="priority_medium"
                                                {{ in_array('medium', old('conditions.priority', [])) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="priority_medium">Medium</label>
                                        </div>
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="conditions[priority][]"
                                                value="low" id="priority_low"
                                                {{ in_array('low', old('conditions.priority', [])) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="priority_low">Low</label>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Source Platform -->
                            <div class="mb-3">
                                <label class="form-label">Source Platform</label>
                                <div class="d-flex flex-wrap gap-3">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="conditions[source_platform][]"
                                            value="facebook" id="source_facebook"
                                            {{ in_array('facebook', old('conditions.source_platform', [])) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="source_facebook">Facebook</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="conditions[source_platform][]"
                                            value="google" id="source_google"
                                            {{ in_array('google', old('conditions.source_platform', [])) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="source_google">Google</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="conditions[source_platform][]"
                                            value="instagram" id="source_instagram"
                                            {{ in_array('instagram', old('conditions.source_platform', [])) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="source_instagram">Instagram</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="conditions[source_platform][]"
                                            value="website" id="source_website"
                                            {{ in_array('website', old('conditions.source_platform', [])) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="source_website">Website</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="conditions[source_platform][]"
                                            value="referral" id="source_referral"
                                            {{ in_array('referral', old('conditions.source_platform', [])) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="source_referral">Referral</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="conditions[source_platform][]"
                                            value="other" id="source_other"
                                            {{ in_array('other', old('conditions.source_platform', [])) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="source_other">Other</label>
                                    </div>
                                </div>
                            </div>





                            <!-- Date Range -->
                            <div class="mb-3">
                                <label class="form-label">Date Range</label>
                                <div class="row">
                                    <div class="col-md-4">
                                        <select class="form-select form-select-sm" name="conditions[date_range][field]">
                                            <option value="">None</option>
                                            <option value="created_at" {{ old('conditions.date_range.field') === 'created_at' ? 'selected' : '' }}>Created Date</option>
                                            <option value="updated_at" {{ old('conditions.date_range.field') === 'updated_at' ? 'selected' : '' }}>Updated Date</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <input type="date" class="form-control form-control-sm"
                                            name="conditions[date_range][start]"
                                            value="{{ old('conditions.date_range.start') }}">
                                    </div>
                                    <div class="col-md-4">
                                        <input type="date" class="form-control form-control-sm"
                                            name="conditions[date_range][end]"
                                            value="{{ old('conditions.date_range.end') }}">
                                    </div>
                                </div>
                            </div>

                            <!-- Additional Flags -->
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="conditions[has_follow_up]"
                                            value="1" id="has_follow_up"
                                            {{ old('conditions.has_follow_up') ? 'checked' : '' }}>
                                        <label class="form-check-label" for="has_follow_up">Has Follow-up</label>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="conditions[is_overdue]"
                                            value="1" id="is_overdue"
                                            {{ old('conditions.is_overdue') ? 'checked' : '' }}>
                                        <label class="form-check-label" for="is_overdue">Overdue (No follow-up in
                                            48h)</label>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="conditions[is_proper]"
                                            value="1" id="is_proper"
                                            {{ old('conditions.is_proper') ? 'checked' : '' }}>
                                        <label class="form-check-label" for="is_proper">Is Proper Lead</label>
                                    </div>
                                </div>
                            </div>

                            <div class="mt-4">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fa fa-save"></i> Create Filter
                                </button>
                                <a href="{{ route('admin.filters.index') }}" class="btn btn-secondary">
                                    <i class="fa fa-times"></i> Cancel
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            $(document).ready(function() {
                $('.select2-multi').select2({
                    placeholder: "Select options",
                    allowClear: true,
                    width: '100%'
                });
            });

            function showToast(message, type = 'success') {
                $.notify({
                    title: type === 'success' ? 'Success' : type === 'error' ? 'Error' : 'Info',
                    message: message
                }, {
                    type: type === 'error' ? 'danger' : type,
                    allow_dismiss: true,
                    newest_on_top: true,
                    mouse_over: true,
                    showProgressbar: false,
                    spacing: 10,
                    timer: 3000,
                    placement: {
                        from: 'top',
                        align: 'right'
                    },
                    offset: 20,
                    z_index: 2000,
                    animate: {
                        enter: 'animated fadeInRight',
                        exit: 'animated fadeOutRight'
                    }
                });
            }

            @if(session('success'))
                showToast('{{ session('success') }}', 'success');
            @endif

            @if($errors->any())
                showToast('{{ $errors->first() }}', 'error');
            @endif
        </script>
    @endpush
@endsection
