@extends('layouts.master')

@section('main_content')
<div class="container-fluid">
    <div class="page-title">
        <div class="row">
            <div class="col-6">
                <h3>Report Settings</h3>
            </div>
            <div class="col-6">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}"><i data-feather="home"></i></a></li>
                    <li class="breadcrumb-item">Reports</li>
                    <li class="breadcrumb-item active">Settings</li>
                </ol>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header pb-0">
                    <h5>EOD Report Configuration</h5>
                    <span>Select which lead statuses should be summarized in the End of Day (EOD) Performance Report.</span>
                </div>
                <div class="card-body">
                    <form id="report-settings-form">
                        @csrf
                        <div class="row g-4">
                            @foreach($statuses as $status)
                            <div class="col-md-6">
                                <div class="card border-primary h-100 shadow-sm">
                                    <div class="card-header py-2" style="background-color: rgba(115, 102, 255, 0.05); border-bottom: 2px solid rgba(115, 102, 255, 0.1);">
                                        <div class="form-check checkbox checkbox-primary mb-0">
                                            <input class="form-check-input" id="status-{{ $status->id }}" 
                                                   type="checkbox" name="eod_status_ids[]" value="{{ $status->id }}"
                                                   {{ in_array($status->id, $settings->eod_report_status_ids ?? []) ? 'checked' : '' }}>
                                            <label class="form-check-label font-weight-bold" for="status-{{ $status->id }}" style="color: #7366ff; font-size: 1.1rem;">
                                                <i class="fa fa-folder-open me-2"></i> {{ $status->name }}
                                            </label>
                                        </div>
                                    </div>
                                    <div class="card-body py-2">
                                        @if($status->children->count() > 0)
                                            <div class="ms-4">
                                                @foreach($status->children as $child)
                                                <div class="form-check checkbox checkbox-secondary mb-1">
                                                    <input class="form-check-input" id="status-{{ $child->id }}" 
                                                           type="checkbox" name="eod_status_ids[]" value="{{ $child->id }}"
                                                           {{ in_array($child->id, $settings->eod_report_status_ids ?? []) ? 'checked' : '' }}>
                                                    <label class="form-check-label" for="status-{{ $child->id }}">
                                                        {{ $child->name }}
                                                    </label>
                                                </div>
                                                @endforeach
                                            </div>
                                        @else
                                            <p class="text-muted small mb-0 ms-2">No child statuses</p>
                                        @endif
                                    </div>
                                </div>
                            </div>
                            @endforeach
                        </div>

                        <div class="card-footer text-end mt-4">
                            <button class="btn btn-primary" type="submit">Update Report Settings</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    $('#report-settings-form').on('submit', function(e) {
        e.preventDefault();
        
        let formData = new FormData(this);
        
        $.ajax({
            url: '{{ route("admin.reports.settings.update") }}',
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Success',
                        text: response.message,
                        timer: 2000,
                        showConfirmButton: false
                    });
                }
            },
            error: function(xhr) {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Something went wrong while updating settings.'
                });
            }
        });
    });
</script>
@endpush
@endsection
