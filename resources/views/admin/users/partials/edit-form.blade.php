<div class="modal-header">
    <h5 class="modal-title">Edit User</h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
</div>
<form id="edit-user-form">
    @csrf
    @method('PUT')
    <input type="hidden" name="user_id" value="{{ $user->id }}">

    <div class="modal-body">
        <div class="row">
            <div class="col-md-6 mb-3">
                <label for="edit_name" class="form-label">Full Name <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="edit_name" name="name" value="{{ $user->name }}" required>
                <div class="invalid-feedback"></div>
            </div>

            <div class="col-md-6 mb-3">
                <label for="edit_email" class="form-label">Email Address <span class="text-danger">*</span></label>
                <input type="email" class="form-control" id="edit_email" name="email" value="{{ $user->email }}"
                    required>
                <div class="invalid-feedback"></div>
            </div>

            <div class="col-md-6 mb-3">
                <label for="edit_phone" class="form-label">Phone Number</label>
                <input type="text" class="form-control" id="edit_phone" name="phone" value="{{ $user->phone }}">
                <div class="invalid-feedback"></div>
            </div>

            <div class="col-md-4 mb-3">
                <label for="edit_primary_language" class="form-label">Primary Language</label>
                <select class="form-select" id="edit_primary_language" name="primary_language_id">
                    <option value="">Select Language</option>
                    @foreach($languages as $language)
                        <option value="{{ $language->id }}" {{ $user->primary_language_id == $language->id ? 'selected' : '' }}>
                            {{ $language->name }}
                        </option>
                    @endforeach
                </select>
                <div class="invalid-feedback"></div>
            </div>

            <div class="col-md-4 mb-3">
                <label for="edit_secondary_language" class="form-label">Secondary Language</label>
                <select class="form-select" id="edit_secondary_language" name="secondary_language_id">
                    <option value="">Select Language</option>
                    @foreach($languages as $language)
                        <option value="{{ $language->id }}" {{ $user->secondary_language_id == $language->id ? 'selected' : '' }}>
                            {{ $language->name }}
                        </option>
                    @endforeach
                </select>
                <div class="invalid-feedback"></div>
            </div>

            <div class="col-md-4 mb-3">
                <label for="edit_other_language" class="form-label">Other Language</label>
                <select class="form-select" id="edit_other_language" name="other_language_id">
                    <option value="">Select Language</option>
                    @foreach($languages as $language)
                        <option value="{{ $language->id }}" {{ $user->other_language_id == $language->id ? 'selected' : '' }}>
                            {{ $language->name }}
                        </option>
                    @endforeach
                </select>
                <div class="invalid-feedback"></div>
            </div>

            <div class="col-md-6 mb-3">
                <label for="edit_role" class="form-label">Role <span class="text-danger">*</span></label>
                <select class="form-select" id="edit_role" name="role" required>
                    <option value="">Select Role</option>
                    @foreach($roles as $role)
                        <option value="{{ $role->name }}" {{ $user->hasRole($role->name) ? 'selected' : '' }}>
                            {{ $role->name }}
                        </option>
                    @endforeach
                </select>
                <div class="invalid-feedback"></div>
            </div>

            <div class="col-md-6 mb-3">
                <label for="edit_password" class="form-label">New Password <small class="text-muted">(leave blank to
                        keep current)</small></label>
                <input type="password" class="form-control" id="edit_password" name="password">
                <div class="invalid-feedback"></div>
            </div>

            <div class="col-md-6 mb-3">
                <label for="edit_password_confirmation" class="form-label">Confirm New Password</label>
                <input type="password" class="form-control" id="edit_password_confirmation"
                    name="password_confirmation">
                <div class="invalid-feedback"></div>
            </div>

            <div class="col-md-6 mb-3">
                <label for="edit_team_id" class="form-label">Marketing Team <small class="text-muted">(Optional)</small></label>
                <select class="form-select" id="edit_team_id" name="team_id">
                    <option value="">No Team</option>
                    @if(isset($teams))
                        @foreach($teams as $team)
                            <option value="{{ $team->id }}" {{ $user->team_id == $team->id ? 'selected' : '' }}>{{ $team->name }}</option>
                        @endforeach
                    @endif
                </select>
                <div class="invalid-feedback"></div>
            </div>

            <div class="col-md-12 mb-3">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="edit_is_active" name="is_active" value="1" {{ $user->is_active ? 'checked' : '' }}>
                    <label class="form-check-label" for="edit_is_active">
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
                @php $assignedProductIds = $user->products->pluck('id')->toArray(); @endphp
                <select class="form-select" name="product_ids[]" multiple size="4">
                    @foreach($products as $product)
                        <option value="{{ $product->id }}" {{ in_array($product->id, $assignedProductIds) ? 'selected' : '' }}>
                            {{ $product->name }}
                        </option>
                    @endforeach
                </select>
                <small class="text-muted">Leads with these products will be auto-assigned to this user first.</small>
            </div>
            @endif
        </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary">Update User</button>
    </div>
</form>

<script>
    $(document).ready(function () {
        // Validation for Name (Only alphabets and spaces)
        $('#edit_name').on('input', function () {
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
        $('#edit_phone').on('input', function () {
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
        $('#edit_password_confirmation').on('input', function () {
            let password = $('#edit_password').val();
            let confirmPassword = $(this).val();

            if (confirmPassword && password !== confirmPassword) {
                $(this).addClass('is-invalid');
                $(this).siblings('.invalid-feedback').text('Passwords do not match.');
            } else {
                $(this).removeClass('is-invalid');
                $(this).siblings('.invalid-feedback').text('');
            }
        });

        $('#edit-user-form').on('submit', function (e) {
            e.preventDefault();

            let userId = $('input[name="user_id"]').val();

            // Clear previous errors
            $('.is-invalid').removeClass('is-invalid');
            $('.invalid-feedback').text('');

            // Client-side validation checks
            let isValid = true;

            // Name check
            let name = $('#edit_name').val();
            if (!/^[a-zA-Z\s]+$/.test(name)) {
                $('#edit_name').addClass('is-invalid');
                $('#edit_name').siblings('.invalid-feedback').text('Name should only contain alphabets and spaces.');
                isValid = false;
            }

            // Phone check
            let phone = $('#edit_phone').val();
            if (phone && !/^\d{10}$/.test(phone)) {
                $('#edit_phone').addClass('is-invalid');
                $('#edit_phone').siblings('.invalid-feedback').text('Phone number must be exactly 10 digits.');
                isValid = false;
            }

            // Password confirmation check
            let password = $('#edit_password').val();
            let confirmPassword = $('#edit_password_confirmation').val();
            if (password && password !== confirmPassword) {
                $('#edit_password_confirmation').addClass('is-invalid');
                $('#edit_password_confirmation').siblings('.invalid-feedback').text('Passwords do not match.');
                isValid = false;
            }

            if (!isValid) return;

            $.ajax({
                url: `/admin/users/${userId}`,
                method: 'PUT',
                data: $(this).serialize(),
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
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
                        showToast('Error updating user', 'error');
                    }
                }
            });
        });
    });
</script>