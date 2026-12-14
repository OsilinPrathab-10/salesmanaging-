<div class="modal-header">
    <h5 class="modal-title">Add New Lead</h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
</div>
<form id="create-lead-form">
    <div class="modal-body">
        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label">Full Name <span class="text-danger">*</span></label>
                <input type="text" class="form-control" name="full_name" required>
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label">Phone <span class="text-danger">*</span></label>
                <input type="text" class="form-control" name="phone" id="create_phone" required>
            </div>
        </div>

        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label">Email</label>
                <input type="email" class="form-control" name="email">
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label">Source Platform <span class="text-danger">*</span></label>
                <select class="form-select" name="source_platform" required>
                    <option value="">Select Source</option>
                    <option value="facebook">Facebook</option>
                    <option value="instagram">Instagram</option>
                    <option value="google">Google</option>
                    <option value="whatsapp">WhatsApp</option>
                    <option value="landing_page">Landing Page</option>
                    <option value="manual">Manual</option>
                </select>
            </div>
        </div>

        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label">Campaign</label>
                <select class="form-select" name="campaign_id">
                    <option value="">Select Campaign</option>
                    @foreach($campaigns as $campaign)
                        <option value="{{ $campaign->id }}">{{ $campaign->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label">Lead Status <span class="text-danger">*</span></label>
                <select class="form-select" name="lead_status_id" id="lead_status_id" required>
                    <option value="">Select Status</option>
                    @foreach($statuses as $status)
                        <option value="{{ $status->id }}" {{ $status->id == 1 ? 'selected' : '' }}>{{ $status->name }}</option>
                        @if(isset($status->children) && $status->children->count() > 0)
                            @foreach($status->children as $child)
                                <option value="{{ $child->id }}">&nbsp;&nbsp;&nbsp;&nbsp;&mdash; {{ $child->name }}</option>
                            @endforeach
                        @endif
                    @endforeach
                </select>
            </div>
        </div>

        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label">Priority <span class="text-danger">*</span></label>
                <select class="form-select" name="priority" required>
                    <option value="low">Low</option>
                    <option value="medium" selected>Medium</option>
                    <option value="high">High</option>
                </select>
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label">Assign To</label>
                <select class="form-select" name="assigned_to">
                    <option value="">Unassigned</option>
                    @foreach($users as $user)
                        <option value="{{ $user->id }}">{{ $user->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label">Location</label>
                <input type="text" class="form-control" name="location">
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label">Country</label>
                <input type="text" class="form-control" name="country" value="India" readonly>
            </div>
        </div>

        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label">State</label>
                <select class="form-select" name="state_id" id="state_id">
                    <option value="">Select State</option>
                    @foreach($states as $state)
                        <option value="{{ $state->id }}">{{ $state->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label">City</label>
                <select class="form-select" name="city_id" id="city_id" disabled>
                    <option value="">Select State First</option>
                </select>
            </div>
        </div>

        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label">Language</label>
                <select class="form-select" name="language">
                    <option value="">Select Language</option>
                    <option value="English">English</option>
                    <option value="Hindi">Hindi</option>
                    <option value="Marathi">Marathi</option>
                    <option value="Gujarati">Gujarati</option>
                    <option value="Tamil">Tamil</option>
                    <option value="Telugu">Telugu</option>
                    <option value="Kannada">Kannada</option>
                    <option value="Malayalam">Malayalam</option>
                    <option value="Bengali">Bengali</option>
                    <option value="Punjabi">Punjabi</option>
                    <option value="Other">Other</option>
                </select>
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label">Pincode</label>
                <input type="text" class="form-control" name="pincode">
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label">Interested Product/Service</label>
            <select class="form-select" name="product_id">
                <option value="">Select Product</option>
                @foreach($products as $product)
                    <option value="{{ $product->id }}">{{ $product->name }}</option>
                @endforeach
            </select>
        </div>

        <div class="mb-3">
            <label class="form-label">Notes</label>
            <textarea class="form-control" name="notes" rows="3"></textarea>
        </div>

        <div class="mb-3">
            <label class="form-label">Company Notes</label>
            <textarea class="form-control" name="description" rows="3"></textarea>
        </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary">
            <i class="fa fa-save"></i> Create Lead
        </button>
    </div>
</form>

<script>
    (function ($) {
        // Initialize Select2 for Location fields
        $('#state_id').select2({
            dropdownParent: $('#create-lead-form').parent(),
            placeholder: "Select State",
            allowClear: true,
            width: '100%'
        });

        $('#city_id').select2({
            dropdownParent: $('#create-lead-form').parent(),
            placeholder: "Select City",
            allowClear: true,
            width: '100%'
        });

        // Load cities on state change
        $('#state_id').on('change', function () {
            const stateId = $(this).val();
            const $citySelect = $('#city_id');

            $citySelect.empty().append('<option value="">Select City</option>');

            if (stateId) {
                $citySelect.prop('disabled', true); // Disable while loading

                $.ajax({
                    url: `{{ url('api/locations/states') }}/${stateId}/cities`,
                    method: 'GET',
                    success: function (response) {
                        if (response.success && response.cities.length > 0) {
                            response.cities.forEach(function (city) {
                                $citySelect.append(new Option(city.name, city.id));
                            });
                            $citySelect.prop('disabled', false);
                        } else {
                            $citySelect.append('<option value="">No cities found</option>');
                            $citySelect.prop('disabled', false);
                        }
                    },
                    error: function () {
                        showToast('Error loading cities', 'error');
                        $citySelect.prop('disabled', false);
                    }
                });
            } else {
                $citySelect.prop('disabled', true);
                $citySelect.append('<option value="">Select State First</option>');
            }
        });



        // ── Phone digit validation (real-time) ──────────────────────────────────
        let _phoneToastShown = false;
        $('#create_phone').on('input', function () {
            const digits = $(this).val().replace(/\D/g, '').length;
            if (digits > 10) {
                $(this).css('border-color', '#FC4438');
                if (!_phoneToastShown) {
                    _phoneToastShown = true;
                    showToast('Phone number must not exceed 10 digits.', 'error');
                    setTimeout(function () { _phoneToastShown = false; }, 3500);
                }
            } else {
                $(this).css('border-color', '');
            }
        });

        $('#create-lead-form').on('submit', function (e) {
            e.preventDefault();

            // Block submit if phone has more than 10 digits
            const phoneDigits = $('#create_phone').val().replace(/\D/g, '').length;
            if (phoneDigits > 10) {
                $('#create_phone').css('border-color', '#FC4438').focus();
                showToast('Phone number must not exceed 10 digits.', 'error');
                return;
            }

            $.ajax({
                url: '{{ route("admin.leads.store") }}',
                method: 'POST',
                data: $(this).serialize(),
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: function (response) {
                    if (response.success) {
                        $('#leadModal').modal('hide');
                        showToast(response.message, 'success');
                        window.loadLeadsNow(); // Refresh table, stay on current page
                    }
                },
                error: function (xhr) {
                    if (xhr.status === 422) {
                        let errors = xhr.responseJSON.errors;
                        if (errors) {
                            let errorMsg = Object.values(errors).flat().join('<br>');
                            showToast(errorMsg, 'error');
                        } else {
                            showToast(xhr.responseJSON.message || 'Validation error', 'error');
                        }
                    } else {
                        showToast('Error creating lead', 'error');
                    }
                }
            });
        });
    })(jQuery);
</script>