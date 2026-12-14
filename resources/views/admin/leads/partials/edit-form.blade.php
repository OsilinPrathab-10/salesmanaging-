<div class="modal-header">
    <h5 class="modal-title">Edit Lead</h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
</div>
<form id="edit-lead-form">
    <input type="hidden" name="_method" value="PUT">
    <div class="modal-body">
        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label">Full Name <span class="text-danger">*</span></label>
                <input type="text" class="form-control" name="full_name" value="{{ $lead->full_name }}" required>
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label">Phone <span class="text-danger">*</span></label>
                <input type="text" class="form-control" name="phone" id="edit_phone" value="{{ $lead->phone }}"
                    required>
            </div>
        </div>

        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label">Email</label>
                <input type="email" class="form-control" name="email" value="{{ $lead->email }}">
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label">Source Platform <span class="text-danger">*</span></label>
                <select class="form-select" name="source_platform" required>
                    <option value="facebook" {{ $lead->source_platform == 'facebook' ? 'selected' : '' }}>Facebook
                    </option>
                    <option value="instagram" {{ $lead->source_platform == 'instagram' ? 'selected' : '' }}>Instagram
                    </option>
                    <option value="google" {{ $lead->source_platform == 'google' ? 'selected' : '' }}>Google</option>
                    <option value="whatsapp" {{ $lead->source_platform == 'whatsapp' ? 'selected' : '' }}>WhatsApp
                    </option>
                    <option value="landing_page" {{ $lead->source_platform == 'landing_page' ? 'selected' : '' }}>Landing
                        Page</option>
                    <option value="manual" {{ $lead->source_platform == 'manual' ? 'selected' : '' }}>Manual</option>
                </select>
            </div>
        </div>

        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label">Campaign</label>
                <select class="form-select" name="campaign_id">
                    <option value="">Select Campaign</option>
                    @foreach($campaigns as $campaign)
                        <option value="{{ $campaign->id }}" {{ $lead->campaign_id == $campaign->id ? 'selected' : '' }}>
                            {{ $campaign->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label">Lead Status <span class="text-danger">*</span></label>
                @php
                    $selectedStatusId = $lead->sub_status_id ?? $lead->lead_status_id;
                @endphp
                <select class="form-select" name="lead_status_id" id="lead_status_id" required>
                    <option value="">Select Status</option>
                    @foreach($statuses as $status)
                        <option value="{{ $status->id }}" {{ $selectedStatusId == $status->id ? 'selected' : '' }}>
                            {{ $status->name }}
                        </option>
                        @if(isset($status->children) && $status->children->count() > 0)
                            @foreach($status->children as $child)
                                <option value="{{ $child->id }}" {{ $selectedStatusId == $child->id ? 'selected' : '' }}>
                                    &nbsp;&nbsp;&nbsp;&nbsp;&mdash; {{ $child->name }}
                                </option>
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
                    <option value="low" {{ $lead->priority == 'low' ? 'selected' : '' }}>Low</option>
                    <option value="medium" {{ $lead->priority == 'medium' ? 'selected' : '' }}>Medium</option>
                    <option value="high" {{ $lead->priority == 'high' ? 'selected' : '' }}>High</option>
                </select>
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label">Assign To</label>
                <select class="form-select" name="assigned_to">
                    <option value="">Unassigned</option>
                    @foreach($users as $user)
                        <option value="{{ $user->id }}" {{ $lead->assigned_to == $user->id ? 'selected' : '' }}>
                            {{ $user->name }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label">Location (Area)</label>
                <input type="text" class="form-control" name="location" value="{{ $lead->location }}">
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label">Country</label>
                <input type="text" class="form-control" name="country" value="India" readonly>
            </div>
        </div>

        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label">State</label>
                <select class="form-select" name="state_id" id="edit_state_id">
                    <option value="">Select State</option>
                    @foreach($states as $state)
                        <option value="{{ $state->id }}" {{ ($lead->state_id == $state->id) || ($lead->state == $state->name) ? 'selected' : '' }}>
                            {{ $state->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label">City</label>
                <select class="form-select" name="city_id" id="edit_city_id" disabled>
                    <option value="">Select State First</option>
                </select>
            </div>
        </div>

        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label">Language</label>
                <select class="form-select" name="language">
                    <option value="">Select Language</option>
                    <option value="English" {{ $lead->language == 'English' ? 'selected' : '' }}>English</option>
                    <option value="Hindi" {{ $lead->language == 'Hindi' ? 'selected' : '' }}>Hindi</option>
                    <option value="Marathi" {{ $lead->language == 'Marathi' ? 'selected' : '' }}>Marathi</option>
                    <option value="Gujarati" {{ $lead->language == 'Gujarati' ? 'selected' : '' }}>Gujarati</option>
                    <option value="Tamil" {{ $lead->language == 'Tamil' ? 'selected' : '' }}>Tamil</option>
                    <option value="Telugu" {{ $lead->language == 'Telugu' ? 'selected' : '' }}>Telugu</option>
                    <option value="Kannada" {{ $lead->language == 'Kannada' ? 'selected' : '' }}>Kannada</option>
                    <option value="Malayalam" {{ $lead->language == 'Malayalam' ? 'selected' : '' }}>Malayalam</option>
                    <option value="Bengali" {{ $lead->language == 'Bengali' ? 'selected' : '' }}>Bengali</option>
                    <option value="Punjabi" {{ $lead->language == 'Punjabi' ? 'selected' : '' }}>Punjabi</option>
                    <option value="Other" {{ $lead->language == 'Other' ? 'selected' : '' }}>Other</option>
                </select>
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label">Pincode</label>
                <input type="text" class="form-control" name="pincode" value="{{ $lead->pincode }}">
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label">Interested Product/Service</label>
            <select class="form-select" name="product_id">
                <option value="">Select Product</option>
                @foreach($products as $product)
                    <option value="{{ $product->id }}" {{ $lead->product_id == $product->id ? 'selected' : '' }}>
                        {{ $product->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="mb-3">
            <label class="form-label">Notes</label>
            <textarea class="form-control" name="notes" rows="3">{{ $lead->notes }}</textarea>
        </div>

        <div class="mb-3">
            <label class="form-label">Company Notes</label>
            <textarea class="form-control" name="description" rows="3">{{ $lead->description }}</textarea>
        </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary">
            <i class="fa fa-save"></i> Update Lead
        </button>
    </div>
</form>

<script>
    (function ($) {
        // Initialize Select2 for Location fields in Edit Form
        $('#edit_state_id').select2({
            dropdownParent: $('#edit-lead-form').parent(),
            placeholder: "Select State",
            allowClear: true,
            width: '100%'
        });

        $('#edit_city_id').select2({
            dropdownParent: $('#edit-lead-form').parent(),
            placeholder: "Select City",
            allowClear: true,
            width: '100%'
        });

        // Load cities function
        function loadEditCities(stateId, selectedCityId = null, selectedCityName = null) {
            const $citySelect = $('#edit_city_id');
            $citySelect.empty().append('<option value="">Select City</option>');

            if (stateId) {
                $citySelect.prop('disabled', true);

                $.ajax({
                    url: `{{ url('api/locations/states') }}/${stateId}/cities`,
                    method: 'GET',
                    success: function (response) {
                        if (response.success && response.cities.length > 0) {
                            response.cities.forEach(function (city) {
                                // Select if ID matches OR Name matches (for legacy data)
                                const isSelected = (selectedCityId && city.id == selectedCityId) ||
                                    (selectedCityName && city.name.toLowerCase() === selectedCityName.toLowerCase());

                                $citySelect.append(new Option(city.name, city.id, false, isSelected));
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
        }

        // Handle state change
        $('#edit_state_id').on('change', function () {
            loadEditCities($(this).val());
        });

        // Initial load if state is selected
        const initialEditStateId = $('#edit_state_id').val();
        const initialEditCityId = '{{ $lead->city_id }}';
        const initialEditCityName = '{{ $lead->city }}';

        if (initialEditStateId) {
            loadEditCities(initialEditStateId, initialEditCityId, initialEditCityName);
        }



        // ── Phone digit validation (real-time) ──────────────────────────────────
        let _editPhoneToastShown = false;
        $('#edit_phone').on('input', function () {
            const digits = $(this).val().replace(/\D/g, '').length;
            if (digits > 10) {
                $(this).css('border-color', '#FC4438');
                if (!_editPhoneToastShown) {
                    _editPhoneToastShown = true;
                    showToast('Phone number must not exceed 10 digits.', 'error');
                    setTimeout(function () { _editPhoneToastShown = false; }, 3500);
                }
            } else {
                $(this).css('border-color', '');
            }
        });

        $('#edit-lead-form').on('submit', function (e) {
            e.preventDefault();

            // Block submit if phone has more than 10 digits
            const phoneDigits = $('#edit_phone').val().replace(/\D/g, '').length;
            if (phoneDigits > 10) {
                $('#edit_phone').css('border-color', '#FC4438').focus();
                showToast('Phone number must not exceed 10 digits.', 'error');
                return;
            }

            $.ajax({
                url: '{{ route("admin.leads.update", $lead->id) }}',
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
                        showToast('Error updating lead', 'error');
                    }
                }
            });
        });
    })(jQuery);
</script>