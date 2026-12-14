@extends('layouts.master')

@section('main_content')
    <div class="container-fluid">
        <div class="page-title">
            <div class="row">
                <div class="col-6">
                    <h3>Edit Automation</h3>
                </div>
                <div class="col-6">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}"><i data-feather="home"></i></a>
                        </li>
                        <li class="breadcrumb-item"><a href="{{ route('admin.whatsapp.index') }}">WhatsApp</a></li>
                        <li class="breadcrumb-item active">Edit Automation</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <div class="container-fluid">
        <div class="row justify-content-center">
            <div class="col-md-8">

                @if(session('success'))
                    <div class="alert alert-success alert-dismissible fade show">
                        <i class="fa fa-check-circle me-2"></i>{{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif
                @if(session('error'))
                    <div class="alert alert-danger alert-dismissible fade show">
                        <i class="fa fa-exclamation-circle me-2"></i>{{ session('error') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif

                <div class="card">
                    <div class="card-header pb-0">
                        <div class="d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">
                                <i class="fa fa-edit me-2 text-primary"></i>
                                Edit: <strong>{{ $automation->name }}</strong>
                            </h5>
                            <a href="{{ route('admin.whatsapp.index') }}" class="btn btn-outline-secondary btn-sm">
                                <i class="fa fa-arrow-left me-1"></i> Back
                            </a>
                        </div>
                    </div>
                    <div class="card-body">

                        <form action="{{ route('admin.whatsapp.automations.update', $automation->id) }}" method="POST"
                            enctype="multipart/form-data">
                            @csrf
                            @method('PUT')

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-semibold">Automation Name <span
                                            class="text-danger">*</span></label>
                                    <input type="text" name="name" class="form-control @error('name') is-invalid @enderror"
                                        value="{{ old('name', $automation->name) }}" required>
                                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-semibold">Template Name <span
                                            class="text-danger">*</span></label>
                                    <input type="text" name="template_name"
                                        class="form-control @error('template_name') is-invalid @enderror"
                                        value="{{ old('template_name', $automation->template_name) }}"
                                        placeholder="e.g. welcome_message" required>
                                    @error('template_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    <small class="text-muted">Must match the exact template name in Gallabox</small>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-semibold">Trigger Event <span class="text-danger">*</span></label>
                                    <input type="text" name="trigger_event" id="trigger_event" list="trigger_events" 
                                           class="form-control @error('trigger_event') is-invalid @enderror" 
                                           value="{{ old('trigger_event', $automation->trigger_event) }}" placeholder="Select or type event..." required>
                                    <datalist id="trigger_events">
                                        <option value="lead_created">New Lead (lead_created)</option>
                                        <option value="lead_assigned">Lead Assigned (lead_assigned)</option>
                                        <option value="status_changed">Status Updated (status_changed)</option>
                                        <option value="lead_converted">Lead Converted (lead_converted)</option>
                                        <option value="follow_up_due">Follow-up Due (follow_up_due)</option>
                                        <option value="follow_up_missed">Follow-up Missed (follow_up_missed)</option>
                                    </datalist>
                                    @error('trigger_event')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    <small class="text-muted">Common events are listed, but you can type any custom event name.</small>
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-semibold">Delay (minutes) <span
                                            class="text-danger">*</span></label>
                                    <input type="number" name="delay_minutes"
                                        class="form-control @error('delay_minutes') is-invalid @enderror"
                                        value="{{ old('delay_minutes', $automation->delay_minutes) }}" min="-1440"
                                        max="10080">
                                    @error('delay_minutes')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    <small class="text-muted">0 = immediate, positive = delay after event, negative = before
                                        event</small>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold">Description</label>
                                <textarea name="description" class="form-control" rows="2"
                                    placeholder="Optional description...">{{ old('description', $automation->description) }}</textarea>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold">Conditions (JSON)</label>
                                <textarea name="conditions"
                                    class="form-control font-monospace @error('conditions') is-invalid @enderror" rows="5"
                                    placeholder='{"source_platform": "facebook"}'>{{ old('conditions', $automation->conditions ? json_encode($automation->conditions, JSON_PRETTY_PRINT) : '') }}</textarea>
                                @error('conditions')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                <small class="text-muted">
                                    Optional JSON conditions. Supported keys:
                                    <code>source_platform</code>, <code>lead_status_id</code>, <code>product_id</code>
                                </small>
                            </div>

                            {{-- ===== TEMPLATE IMAGE SECTION ===== --}}
                            <div class="mb-4">
                                <label class="form-label fw-semibold">
                                    <i class="fa fa-image me-1 text-info"></i> Template Header Image
                                    <span class="badge bg-info text-white ms-1" style="font-size:10px;">Optional</span>
                                </label>

                                @if($automation->image_path)
                                    <div class="mb-2 d-flex align-items-start gap-3">
                                        <img src="{{ asset('storage/' . $automation->image_path) }}" alt="Template image"
                                            class="rounded border" style="max-height:120px; max-width:200px; object-fit:cover;">
                                        <div>
                                            <p class="mb-1 small text-muted">Current image — upload a new one to replace it</p>
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" name="remove_image" value="1"
                                                    id="remove_image">
                                                <label class="form-check-label text-danger small" for="remove_image">
                                                    Remove image (send without template image)
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                @endif

                                <input type="file" name="image" id="image-upload"
                                    class="form-control @error('image') is-invalid @enderror"
                                    accept="image/jpeg,image/png,image/jpg,image/gif,image/webp">
                                @error('image')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                <small class="text-muted">
                                    Upload a JPG/PNG/WebP image (max 5 MB). This image will be sent as the WhatsApp template
                                    header image, overriding Gallabox's default.
                                </small>
                                {{-- Live preview --}}
                                <div id="img-preview-wrap" class="mt-2 d-none">
                                    <img id="img-preview" src="#" alt="Preview" class="rounded border"
                                        style="max-height:120px; max-width:200px; object-fit:cover;">
                                </div>
                            </div>
                            {{-- ===== END TEMPLATE IMAGE SECTION ===== --}}

                            <div class="mb-4">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="is_active" id="is_active"
                                        value="1" {{ old('is_active', $automation->is_active) ? 'checked' : '' }}>
                                    <label class="form-check-label fw-semibold" for="is_active">Active</label>
                                </div>
                                <small class="text-muted">Inactive automations will not trigger messages</small>
                            </div>

                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fa fa-save me-1"></i> Save Changes
                                </button>
                                <a href="{{ route('admin.whatsapp.index') }}" class="btn btn-secondary">
                                    Cancel
                                </a>
                            </div>
                        </form>

                    </div>
                </div>

                {{-- Test Automation Card --}}
                <div class="card">
                    <div class="card-header pb-0">
                        <h5 class="mb-0"><i class="fa fa-flask me-2 text-warning"></i>Test This Automation</h5>
                    </div>
                    <div class="card-body">
                        <p class="text-muted small">Send a test message using this automation to verify it works correctly.
                        </p>
                        <form action="{{ route('admin.whatsapp.automations.test', $automation->id) }}" method="POST">
                            @csrf
                            <div class="row g-2">
                                <div class="col-md-4">
                                    <input type="text" name="phone" class="form-control form-control-sm"
                                        placeholder="Phone (10 digits)" maxlength="10" required>
                                </div>
                                <div class="col-md-5">
                                    <input type="number" name="lead_id" class="form-control form-control-sm"
                                        placeholder="Lead ID" required>
                                </div>
                                <div class="col-md-3">
                                    <button type="submit" class="btn btn-warning btn-sm w-100">
                                        <i class="fa fa-paper-plane me-1"></i> Send Test
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        // Image upload live preview
        document.getElementById('image-upload').addEventListener('change', function (e) {
            const file = e.target.files[0];
            if (!file) return;

            const reader = new FileReader();
            reader.onload = function (ev) {
                document.getElementById('img-preview').src = ev.target.result;
                document.getElementById('img-preview-wrap').classList.remove('d-none');
            };
            reader.readAsDataURL(file);
        });
    </script>
@endpush