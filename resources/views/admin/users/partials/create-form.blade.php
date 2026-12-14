<div class="modal-header">
    <h5 class="modal-title">Add New User</h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
</div>
<form id="create-user-form">
    @csrf
    <div class="modal-body">
        <div class="row">
            <div class="col-md-6 mb-3">
                <label for="name" class="form-label">Full Name <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="name" name="name" required>
                <div class="invalid-feedback"></div>
            </div>

            <div class="col-md-6 mb-3">
                <label for="email" class="form-label">Email Address <span class="text-danger">*</span></label>
                <input type="email" class="form-control" id="email" name="email" required>
                <div class="invalid-feedback"></div>
            </div>

            <div class="col-md-6 mb-3">
                <label for="phone" class="form-label">Phone Number</label>
                <input type="text" class="form-control" id="phone" name="phone">
                <div class="invalid-feedback"></div>
            </div>

            <div class="col-md-4 mb-3">
                <label for="primary_language" class="form-label">Primary Language</label>
                <select class="form-select" id="primary_language" name="primary_language_id">
                    <option value="">Select Language</option>
                    @foreach($languages as $language)
                        <option value="{{ $language->id }}">{{ $language->name }}</option>
                    @endforeach
                </select>
                <div class="invalid-feedback"></div>
            </div>

            <div class="col-md-4 mb-3">
                <label for="secondary_language" class="form-label">Secondary Language</label>
                <select class="form-select" id="secondary_language" name="secondary_language_id">
                    <option value="">Select Language</option>
                    @foreach($languages as $language)
                        <option value="{{ $language->id }}">{{ $language->name }}</option>
                    @endforeach
                </select>
                <div class="invalid-feedback"></div>
            </div>

            <div class="col-md-4 mb-3">
                <label for="other_language" class="form-label">Other Language</label>
                <select class="form-select" id="other_language" name="other_language_id">
                    <option value="">Select Language</option>
                    @foreach($languages as $language)
                        <option value="{{ $language->id }}">{{ $language->name }}</option>
                    @endforeach
                </select>
                <div class="invalid-feedback"></div>
            </div>

            <div class="col-md-6 mb-3">
                <label for="role" class="form-label">Role <span class="text-danger">*</span></label>
                <select class="form-select" id="role" name="role" required>
                    <option value="">Select Role</option>
                    @foreach($roles as $role)
                        <option value="{{ $role->name }}">{{ $role->name }}</option>
                    @endforeach
                </select>
                <div class="invalid-feedback"></div>
            </div>

            <div class="col-md-6 mb-3">
                <label for="password" class="form-label">Password <span class="text-danger">*</span></label>
                <input type="password" class="form-control" id="password" name="password" required>
                <div class="invalid-feedback"></div>
            </div>

            <div class="col-md-6 mb-3">
                <label for="password_confirmation" class="form-label">Confirm Password <span
                        class="text-danger">*</span></label>
                <input type="password" class="form-control" id="password_confirmation" name="password_confirmation"
                    required>
                <div class="invalid-feedback"></div>
            </div>

            <div class="col-md-6 mb-3">
                <label for="team_id" class="form-label">Marketing Team <small class="text-muted">(Optional)</small></label>
                <select class="form-select" id="team_id" name="team_id">
                    <option value="">No Team</option>
                    @if(isset($teams))
                        @foreach($teams as $team)
                            <option value="{{ $team->id }}">{{ $team->name }}</option>
                        @endforeach
                    @endif
                </select>
                <div class="invalid-feedback"></div>
            </div>

            <div class="col-md-12 mb-3">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1" checked>
                    <label class="form-check-label" for="is_active">
                        Active User
                    </label>
                </div>
            </div>

            @if(isset($products) && $products->count() > 0)
                <div class="col-md-12 mb-3">
                    <label class="form-label">
                        <i class="fa fa-box me-1"></i> Assigned Products
                        <small class="text-muted">(Hold Ctrl/Cmd to select multiple)</small>
                    </label>
                    <select class="form-select" name="product_ids[]" multiple size="4">
                        @foreach($products as $product)
                            <option value="{{ $product->id }}">{{ $product->name }}</option>
                        @endforeach
                    </select>
                    <small class="text-muted">Leads with these products will be auto-assigned to this user first.</small>
                </div>
            @endif
        </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary">Create User</button>
    </div>
</form>

<script>
    $(document).ready(function () {
        // Validation for Name (Only alphabets and spaces)
        $('#name').on('input', function () {
            let value = $(this).val();
            let cleanValue = value.replace(/[^a-zA-Z\s]/g, '');
            if (value !== cleanValue) {
                $(this).val(cleanValue);
                $(this).addClass('is-invalid');
                $(this).siblings('.invalid-feedback').text('Name should only contain alphabets and spaces.');
            } else {
                $(this).removeClass('is-invalid');
                $(this).siblings('.invalid-feedback').text('');
            }
        });

        // Validation for Phone (Only numbers, max 10 digits)
        $('#phone').on('input', function () {
            let value = $(this).val();
            let cleanValue = value.replace(/\D/g, '').substring(0, 10);

            if (value !== cleanValue) {
                $(this).val(cleanValue);
            }

            if (cleanValue.length > 0 && cleanValue.length !== 10) {
                $(this).addClass('is-invalid');
                $(this).siblings('.invalid-feedback').text('Phone number must be exactly 10 digits.');
            } else {
                $(this).removeClass('is-invalid');
                $(this).siblings('.invalid-feedback').text('');
            }
        });

        // Real-time Password Confirmation Check
        $('#password_confirmation').on('input', function () {
            let password = $('#password').val();
            let confirmPassword = $(this).val();

            if (confirmPassword && password !== confirmPassword) {
                $(this).addClass('is-invalid');
                $(this).siblings('.invalid-feedback').text('Passwords do not match.');
            } else {
                $(this).removeClass('is-invalid');
                $(this).siblings('.invalid-feedback').text('');
            }
        });

        $('#create-user-form').on('submit', function (e) {
            e.preventDefault();

            // Clear previous errors
            $('.is-invalid').removeClass('is-invalid');
            $('.invalid-feedback').text('');

            // Client-side validation checks
            let isValid = true;

            // Name check
            let name = $('#name').val();
            if (!/^[a-zA-Z\s]+$/.test(name)) {
                $('#name').addClass('is-invalid');
                $('#name').siblings('.invalid-feedback').text('Name should only contain alphabets and spaces.');
                isValid = false;
            }

            // Phone check
            let phone = $('#phone').val();
            if (phone && !/^\d{10}$/.test(phone)) {
                $('#phone').addClass('is-invalid');
                $('#phone').siblings('.invalid-feedback').text('Phone number must be exactly 10 digits.');
                isValid = false;
            }

            // Password confirmation check
            let password = $('#password').val();
            let confirmPassword = $('#password_confirmation').val();
            if (password !== confirmPassword) {
                $('#password_confirmation').addClass('is-invalid');
                $('#password_confirmation').siblings('.invalid-feedback').text('Passwords do not match.');
                isValid = false;
            }

            if (!isValid) return;

            $.ajax({
                url: '{{ route("admin.users.store") }}',
                method: 'POST',
                data: $(this).serialize(),
                success: function (response) {
                    if (response.success) {
                        $('#userModal').modal('hide');
                        showToast(response.message, 'success');
                        loadUsers();
                    }
                },
                error: function (xhr) {
                    if (xhr.status === 422) {
                        let errors = xhr.responseJSON.errors;
                        Object.keys(errors).forEach(function (key) {
                            let input = $(`[name="${key}"]`);
                            input.addClass('is-invalid');
                            input.siblings('.invalid-feedback').text(errors[key][0]);
                        });
                    } else {
                        showToast('Error creating user', 'error');
                    }
                }
            });
        });
    });
</script>