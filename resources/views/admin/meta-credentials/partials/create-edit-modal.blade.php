<form id="meta-credential-form" method="POST">
    @csrf
    @if(isset($credential))
        @method('PUT')
        <input type="hidden" name="id" value="{{ $credential->id }}">
    @endif

    <div class="row g-3">
        <div class="col-md-12">
            <label class="form-label" for="name">Credential Name <span class="text-danger">*</span></label>
            <input class="form-control" id="name" name="name" type="text" placeholder="e.g. Production App"
                value="{{ $credential->name ?? '' }}" required>
        </div>

        <div class="col-md-6">
            <label class="form-label" for="app_id">App ID <span class="text-danger">*</span></label>
            <input class="form-control" id="app_id" name="app_id" type="text" value="{{ $credential->app_id ?? '' }}"
                required>
        </div>

        <div class="col-md-6">
            <label class="form-label" for="app_secret">App Secret <span class="text-danger">*</span></label>
            <div class="input-group">
                <input class="form-control" id="app_secret" name="app_secret" type="password"
                    value="{{ isset($credential) ? '' : '' }}" {{ isset($credential) ? '' : 'required' }}
                    placeholder="{{ isset($credential) ? 'Leave blank to keep existing' : '' }}">
                <span class="input-group-text"><i class="fa fa-eye-slash toggle-password" style="cursor: pointer;"
                        onclick="togglePassword('app_secret')"></i></span>
            </div>
        </div>

        <div class="col-md-6">
            <label class="form-label" for="page_id">Page ID <span class="text-danger">*</span></label>
            <input class="form-control" id="page_id" name="page_id" type="text" value="{{ $credential->page_id ?? '' }}"
                required>
        </div>

        <div class="col-md-6">
            <label class="form-label" for="page_name">Page Name</label>
            <input class="form-control" id="page_name" name="page_name" type="text"
                value="{{ $credential->page_name ?? '' }}">
        </div>

        <div class="col-md-12">
            <label class="form-label" for="page_access_token">Page Access Token <span
                    class="text-danger">*</span></label>
            <div class="input-group">
                <input class="form-control" id="page_access_token" name="page_access_token" type="password"
                    value="{{ isset($credential) ? '' : '' }}" {{ isset($credential) ? '' : 'required' }}
                    placeholder="{{ isset($credential) ? 'Leave blank to keep existing' : '' }}">
                <span class="input-group-text"><i class="fa fa-eye-slash toggle-password" style="cursor: pointer;"
                        onclick="togglePassword('page_access_token')"></i></span>
            </div>
        </div>

        <div class="col-md-12">
            <label class="form-label" for="verify_token">Verify Token (Webhook)</label>
            <input class="form-control" id="verify_token" name="verify_token" type="text"
                value="{{ $credential->verify_token ?? '' }}">
            <small class="text-muted">Currently configured verify token for webhooks.</small>
        </div>

        <div class="col-md-12">
            <div class="form-check form-switch">
                <input class="form-check-input" id="is_active" type="checkbox" name="is_active" value="1" {{ (isset($credential) && $credential->is_active) ? 'checked' : '' }}>
                <label class="form-check-label" for="is_active">Active</label>
            </div>
        </div>
    </div>
</form>

<script>
    function togglePassword(fieldId) {
        const field = document.getElementById(fieldId);
        const icon = field.nextElementSibling.querySelector('i');
        if (field.type === "password") {
            field.type = "text";
            icon.classList.remove("fa-eye-slash");
            icon.classList.add("fa-eye");
        } else {
            field.type = "password";
            icon.classList.add("fa-eye-slash");
            icon.classList.remove("fa-eye");
        }
    }
</script>