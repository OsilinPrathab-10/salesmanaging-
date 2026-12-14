@extends('layouts.master')

@section('title', 'App Appearance Settings')

@section('main_content')
    <div class="container-fluid">
        <div class="page-title">
            <div class="row">
                <div class="col-6">
                    <h3>App Appearance Settings</h3>
                </div>
                <div class="col-6">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}"><i data-feather="home"></i></a>
                        </li>
                        <li class="breadcrumb-item">Settings</li>
                        <li class="breadcrumb-item active">App Appearance</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <div class="container-fluid">
        <form id="app-settings-form" action="{{ route('admin.app-settings.update') }}" method="POST"
            enctype="multipart/form-data">
            @csrf
            <div class="row">
                <!-- Branding Section -->
                <div class="col-sm-12 col-xl-6">
                    <div class="card">
                        <div class="card-header">
                            <h5>Branding</h5>
                            <span>Customize app identity and visuals</span>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label class="form-label" for="app_name">App Name</label>
                                <input class="form-control" id="app_name" name="app_name" type="text"
                                    value="{{ $settings->app_name }}" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="logo">App Logo (Web/Mobile)</label>
                                <input class="form-control" id="logo" name="logo" type="file"
                                    accept="image/png,image/jpg,image/jpeg">
                                @if($settings->logo_url)
                                    <div class="mt-2">
                                        <img src="{{ $settings->logo_url }}" alt="Logo" class="img-thumbnail"
                                            style="max-height: 100px;">
                                    </div>
                                @endif
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="icon">App Icon (Mobile)</label>
                                <input class="form-control" id="icon" name="icon" type="file" accept="image/png">
                                @if($settings->icon_url)
                                    <div class="mt-2">
                                        <img src="{{ $settings->icon_url }}" alt="Icon" class="img-thumbnail"
                                            style="max-height: 100px;">
                                    </div>
                                @endif
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="favicon">Favicon (Address Bar)</label>
                                <input class="form-control" id="favicon" name="favicon" type="file"
                                    accept="image/png,image/x-icon,image/svg+xml">
                                @if($settings->favicon_url)
                                    <div class="mt-2">
                                        <img src="{{ $settings->favicon_url }}" alt="Favicon" class="img-thumbnail"
                                            style="max-height: 50px;">
                                    </div>
                                @endif
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="splash_screen">Splash Screen</label>
                                <input class="form-control" id="splash_screen" name="splash_screen" type="file"
                                    accept="image/png,image/jpg,image/jpeg">
                                @if($settings->splash_screen_url)
                                    <div class="mt-2">
                                        <img src="{{ $settings->splash_screen_url }}" alt="Splash" class="img-thumbnail"
                                            style="max-height: 100px;">
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Main Theme Colors -->
                <div class="col-sm-12 col-xl-6">
                    <div class="card">
                        <div class="card-header">
                            <h5>Theme Colors</h5>
                            <span>Customize the primary color palette</span>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Primary Color</label>
                                    <input class="form-control form-control-color" name="primary_color" type="color"
                                        value="{{ $settings->primary_color }}">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Secondary Color</label>
                                    <input class="form-control form-control-color" name="secondary_color" type="color"
                                        value="{{ $settings->secondary_color }}">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Accent Color</label>
                                    <input class="form-control form-control-color" name="accent_color" type="color"
                                        value="{{ $settings->accent_color }}">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Font Family</label>
                                    <select class="form-select" name="font_family">
                                        <option value="Roboto" {{ $settings->font_family == 'Roboto' ? 'selected' : '' }}>
                                            Roboto</option>
                                        <option value="Inter" {{ $settings->font_family == 'Inter' ? 'selected' : '' }}>Inter
                                        </option>
                                        <option value="Poppins" {{ $settings->font_family == 'Poppins' ? 'selected' : '' }}>
                                            Poppins</option>
                                        <option value="Montserrat" {{ $settings->font_family == 'Montserrat' ? 'selected' : '' }}>Montserrat</option>
                                    </select>
                                </div>
                            </div>
                            <div class="mb-3">
                                <div class="form-check form-switch m-t-10">
                                    <input class="form-check-input" id="dark_mode_enabled" name="dark_mode_enabled"
                                        type="checkbox" {{ $settings->dark_mode_enabled ? 'checked' : '' }}>
                                    <label class="form-check-label" for="dark_mode_enabled">Enable Dark Mode by
                                        Default</label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Platform Icons Section -->
                <div class="col-sm-12 col-xl-6">
                    <div class="card">
                        <div class="card-header">
                            <h5>Platform Icons</h5>
                            <span>Upload SVG icons for lead source platforms</span>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label" for="facebook_icon">Facebook Icon (SVG)</label>
                                    <input class="form-control" id="facebook_icon" name="facebook_icon" type="file"
                                        accept=".svg">
                                    @if($settings->facebook_icon_url)
                                        <div class="mt-2">
                                            <img src="{{ $settings->facebook_icon_url }}" alt="Facebook" class="img-thumbnail"
                                                style="max-height: 50px;">
                                        </div>
                                    @endif
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label" for="google_icon">Google Icon (SVG)</label>
                                    <input class="form-control" id="google_icon" name="google_icon" type="file"
                                        accept=".svg">
                                    @if($settings->google_icon_url)
                                        <div class="mt-2">
                                            <img src="{{ $settings->google_icon_url }}" alt="Google" class="img-thumbnail"
                                                style="max-height: 50px;">
                                        </div>
                                    @endif
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label" for="instagram_icon">Instagram Icon (SVG)</label>
                                    <input class="form-control" id="instagram_icon" name="instagram_icon" type="file"
                                        accept=".svg">
                                    @if($settings->instagram_icon_url)
                                        <div class="mt-2">
                                            <img src="{{ $settings->instagram_icon_url }}" alt="Instagram" class="img-thumbnail"
                                                style="max-height: 50px;">
                                        </div>
                                    @endif
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label" for="whatsapp_icon">WhatsApp Icon (SVG)</label>
                                    <input class="form-control" id="whatsapp_icon" name="whatsapp_icon" type="file"
                                        accept=".svg">
                                    @if($settings->whatsapp_icon_url)
                                        <div class="mt-2">
                                            <img src="{{ $settings->whatsapp_icon_url }}" alt="WhatsApp" class="img-thumbnail"
                                                style="max-height: 50px;">
                                        </div>
                                    @endif
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label" for="website_icon">Website Icon (SVG)</label>
                                    <input class="form-control" id="website_icon" name="website_icon" type="file"
                                        accept=".svg">
                                    @if($settings->website_icon_url)
                                        <div class="mt-2">
                                            <img src="{{ $settings->website_icon_url }}" alt="Website" class="img-thumbnail"
                                                style="max-height: 50px;">
                                        </div>
                                    @endif
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label" for="referral_icon">Referral Icon (SVG)</label>
                                    <input class="form-control" id="referral_icon" name="referral_icon" type="file"
                                        accept=".svg">
                                    @if($settings->referral_icon_url)
                                        <div class="mt-2">
                                            <img src="{{ $settings->referral_icon_url }}" alt="Referral" class="img-thumbnail"
                                                style="max-height: 50px;">
                                        </div>
                                    @endif
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label" for="other_icon">Other Icon (SVG)</label>
                                    <input class="form-control" id="other_icon" name="other_icon" type="file" accept=".svg">
                                    @if($settings->other_icon_url)
                                        <div class="mt-2">
                                            <img src="{{ $settings->other_icon_url }}" alt="Other" class="img-thumbnail"
                                                style="max-height: 50px;">
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- UI Detail Colors -->
                <div class="col-sm-12">
                    <div class="card">
                        <div class="card-header">
                            <h5>UI Color Details</h5>
                            <span>Customize background, text and status colors</span>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <!-- Background & Surface -->
                                <div class="col-md-3 mb-3">
                                    <label class="form-label">Background Color</label>
                                    <input class="form-control form-control-color w-100" name="background_color"
                                        type="color" value="{{ $settings->background_color }}">
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label class="form-label">Surface Color</label>
                                    <input class="form-control form-control-color w-100" name="surface_color" type="color"
                                        value="{{ $settings->surface_color }}">
                                </div>
                                <!-- Text Colors -->
                                <div class="col-md-3 mb-3">
                                    <label class="form-label">Primary Text</label>
                                    <input class="form-control form-control-color w-100" name="text_primary_color"
                                        type="color" value="{{ $settings->text_primary_color }}">
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label class="form-label">Secondary Text</label>
                                    <input class="form-control form-control-color w-100" name="text_secondary_color"
                                        type="color" value="{{ $settings->text_secondary_color }}">
                                </div>
                            </div>
                            <hr>
                            <div class="row mt-3">
                                <!-- Status Colors -->
                                <div class="col-md-3 mb-3">
                                    <label class="form-label">Success Color</label>
                                    <input class="form-control form-control-color w-100" name="success_color" type="color"
                                        value="{{ $settings->success_color }}">
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label class="form-label">Warning Color</label>
                                    <input class="form-control form-control-color w-100" name="warning_color" type="color"
                                        value="{{ $settings->warning_color }}">
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label class="form-label">Error Color</label>
                                    <input class="form-control form-control-color w-100" name="error_color" type="color"
                                        value="{{ $settings->error_color }}">
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label class="form-label">Info Color</label>
                                    <input class="form-control form-control-color w-100" name="info_color" type="color"
                                        value="{{ $settings->info_color }}">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- WhatsApp Configuration -->
            <div class="row">
                <div class="col-sm-12">
                    <div class="card">
                        <div class="card-header">
                            <h5>WhatsApp Configuration</h5>
                            <span>Set default messages for WhatsApp interactions</span>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label class="form-label" for="default_whatsapp_message">Default Welcome Message</label>
                                <textarea class="form-control" id="default_whatsapp_message" name="default_whatsapp_message"
                                    rows="4"
                                    placeholder="Enter default welcome message...">{{ $settings->default_whatsapp_message }}</textarea>
                                <small class="text-muted">This message will be included in the lead details for quick
                                    access.</small>
                            </div>
                            <hr>
                            <div class="mb-3">
                                <label class="form-label" for="followup_grace_period">Follow-up Grace Period
                                    (Minutes)</label>
                                <input class="form-control" id="followup_grace_period" name="followup_grace_period"
                                    type="number" value="{{ $settings->followup_grace_period }}" min="0" required>
                                <small class="text-muted">Grace period before a pending follow-up is considered
                                    "Missed".</small>
                            </div>
                        </div>
                        <div class="card-footer text-end">
                            <button class="btn btn-primary" type="submit">Save All Settings</button>
                        </div>
                    </div>
                </div>
            </div>
        </form>

        <!-- System Maintenance Section -->
        <div class="row mt-4">
            <div class="col-sm-12">
                <div class="card border-warning">
                    <div class="card-header bg-warning-light">
                        <h5>System Maintenance</h5>
                        <span>Perform system-level maintenance tasks</span>
                    </div>
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-md-9">
                                <h6>Clear Application Cache</h6>
                                <p class="text-muted mb-0">If you make changes to templates, configurations, or routes and
                                    they don't appear, try clearing the cache. This will clear the application cache, route
                                    cache, config cache, and compiled views.</p>
                            </div>
                            <div class="col-md-3 text-end">
                                <button type="button" class="btn btn-warning clear-cache-btn">
                                    <i class="fa fa-refresh me-1"></i> Clear Cache Now
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script>
        function showNotify(message, type) {
            $.notify({
                message: message
            }, {
                type: type,
                allow_dismiss: true,
                newest_on_top: true,
                mouse_over: 'pause',
                showProgressbar: false,
                spacing: 10,
                timer: 2000,
                placement: {
                    from: 'top',
                    align: 'right'
                },
                offset: {
                    x: 30,
                    y: 30
                },
                delay: 1000,
                z_index: 10000,
                animate: {
                    enter: 'animated fadeInRight',
                    exit: 'animated fadeOutRight'
                }
            });
        }

        $(document).ready(function () {
            $('#app-settings-form').on('submit', function (e) {
                e.preventDefault();

                let formData = new FormData(this);

                $.ajax({
                    url: $(this).attr('action'),
                    method: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function (response) {
                        if (response.success) {
                            showNotify(response.message, 'success');
                            setTimeout(function () {
                                location.reload();
                            }, 1000);
                        }
                    },
                    error: function (xhr) {
                        let errorMessage = 'Error saving settings';
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            errorMessage = xhr.responseJSON.message;
                        }
                        showNotify(errorMessage, 'danger');
                    }
                });
            });
        });
    </script>
@endsection