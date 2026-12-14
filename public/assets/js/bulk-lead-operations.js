/**
 * Bulk Lead Operations - Selection and Reassignment
 */

(function () {
    'use strict';

    let selectedLeads = [];

    // Initialize bulk operations when document is ready
    jQuery(document).ready(function () {
        initBulkOperations();
    });

    function initBulkOperations() {
        // Select All checkbox
        jQuery(document).on('change', '#select-all-leads', function () {
            const isChecked = jQuery(this).is(':checked');
            jQuery('.lead-checkbox').prop('checked', isChecked);
            updateSelectedLeads();
        });

        // Individual checkbox
        jQuery(document).on('change', '.lead-checkbox', function () {
            updateSelectedLeads();
            updateSelectAllCheckbox();
        });

        // Bulk reassign button click
        jQuery('#bulk-reassign-btn').on('click', function () {
            if (selectedLeads.length === 0) {
                showToast('Please select at least one lead', 'warning');
                return;
            }
            openBulkReassignModal();
        });

        // Bulk assign product button click
        jQuery('#bulk-assign-product-btn').on('click', function () {
            if (selectedLeads.length === 0) {
                showToast('Please select at least one lead', 'warning');
                return;
            }
            openBulkAssignProductModal();
        });

        // Bulk delete button click
        jQuery('#bulk-delete-btn').on('click', function () {
            if (selectedLeads.length === 0) {
                showToast('Please select at least one lead', 'warning');
                return;
            }
            confirmBulkDelete();
        });

        // Bulk reassign form submit
        jQuery('#bulk-reassign-form').on('submit', function (e) {
            e.preventDefault();
            submitBulkReassign();
        });

        // Bulk assign product form submit
        jQuery('#bulk-assign-product-form').on('submit', function (e) {
            e.preventDefault();
            submitBulkAssignProduct();
        });

        // Load users for bulk reassign dropdown
        loadUsersForBulkReassign();
    }

    function updateSelectedLeads() {
        selectedLeads = [];
        jQuery('.lead-checkbox:checked').each(function () {
            selectedLeads.push(jQuery(this).data('lead-id'));
        });

        const count = selectedLeads.length;

        if (count > 0) {
            jQuery('#selected-count').text(count + ' selected').show();
            jQuery('#bulk-reassign-btn, #bulk-assign-product-btn, #bulk-delete-btn').show();
        } else {
            jQuery('#selected-count').hide();
            jQuery('#bulk-reassign-btn, #bulk-assign-product-btn, #bulk-delete-btn').hide();
        }
    }

    function updateSelectAllCheckbox() {
        const totalCheckboxes = jQuery('.lead-checkbox').length;
        const checkedCheckboxes = jQuery('.lead-checkbox:checked').length;

        if (checkedCheckboxes === 0) {
            jQuery('#select-all-leads').prop('checked', false).prop('indeterminate', false);
        } else if (checkedCheckboxes === totalCheckboxes) {
            jQuery('#select-all-leads').prop('checked', true).prop('indeterminate', false);
        } else {
            jQuery('#select-all-leads').prop('checked', false).prop('indeterminate', true);
        }
    }

    function openBulkReassignModal() {
        const modalEl = document.getElementById('bulkReassignModal');
        if (!modalEl) {
            console.error('Bulk Reassign Modal element not found in DOM');
            return;
        }

        jQuery('#bulk-count').text(selectedLeads.length);
        jQuery('#bulk-reassign-to-user').val('');
        jQuery('#bulk-reassign-reason').val('');

        const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
        modal.show();
    }

    function loadUsersForBulkReassign() {
        const usersListUrl = jQuery('#bulk-reassign-form').data('users-url') || '/admin/users/list';

        jQuery.ajax({
            url: usersListUrl,
            method: 'GET',
            success: function (response) {
                if (response.success && response.data) {
                    let options = '<option value="">Select User...</option>';
                    response.data.forEach(function (user) {
                        options += `<option value="${user.id}">${user.name}</option>`;
                    });
                    jQuery('#bulk-reassign-to-user').html(options);
                }
            },
            error: function (xhr, status, error) {
                console.error('Error loading users:', error);
            }
        });
    }

    function submitBulkReassign() {
        const toUserId = jQuery('#bulk-reassign-to-user').val();
        const reason = jQuery('#bulk-reassign-reason').val();

        if (!toUserId) {
            showToast('Please select a user to assign leads to', 'error');
            return;
        }

        const submitBtn = jQuery('#bulk-reassign-form button[type="submit"]');
        const bulkReassignUrl = jQuery('#bulk-reassign-form').data('bulk-reassign-url') || '/admin/leads/bulk-reassign';
        const csrfToken = jQuery('meta[name="csrf-token"]').attr('content');

        submitBtn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span> Processing...');

        jQuery.ajax({
            url: bulkReassignUrl,
            method: 'POST',
            data: {
                _token: csrfToken,
                lead_ids: selectedLeads,
                to_user_id: toUserId,
                reason: reason
            },
            success: function (response) {
                if (response.success) {
                    showToast(response.message, 'success');

                    // Close modal
                    const modalEl = document.getElementById('bulkReassignModal');
                    if (modalEl) {
                        const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
                        modal.hide();
                    }

                    resetSelection();
                    window.loadLeadsNow();
                } else {
                    showToast(response.message || 'Error performing bulk reassignment', 'error');
                }
            },
            error: function (xhr, status, error) {
                console.error('Bulk reassign error:', error);
                let errorMessage = 'Error performing bulk reassignment';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMessage = xhr.responseJSON.message;
                }
                showToast(errorMessage, 'error');
            },
            complete: function () {
                submitBtn.prop('disabled', false).html('<i class="fa fa-exchange"></i> Reassign Selected');
            }
        });
    }

    function openBulkAssignProductModal() {
        const modalEl = document.getElementById('bulkAssignProductModal');
        if (!modalEl) return;

        jQuery('.selected-leads-count').text(selectedLeads.length);
        jQuery('#bulk-assign-product-id').val('');

        const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
        modal.show();
    }

    function submitBulkAssignProduct() {
        const productId = jQuery('#bulk-assign-product-id').val();
        if (!productId) {
            showToast('Please select a product', 'error');
            return;
        }

        const submitBtn = jQuery('#bulk-assign-product-form button[type="submit"]');
        const csrfToken = jQuery('meta[name="csrf-token"]').attr('content');

        submitBtn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span> Processing...');

        jQuery.ajax({
            url: '/admin/leads/bulk-assign-product',
            method: 'POST',
            data: {
                _token: csrfToken,
                lead_ids: selectedLeads,
                product_id: productId
            },
            success: function (response) {
                if (response.success) {
                    showToast(response.message, 'success');
                    bootstrap.Modal.getOrCreateInstance(document.getElementById('bulkAssignProductModal')).hide();
                    resetSelection();
                    window.loadLeadsNow();
                }
            },
            error: function (xhr) {
                showToast(xhr.responseJSON?.message || 'Error processing request', 'error');
            },
            complete: function () {
                submitBtn.prop('disabled', false).html('<i class="fa fa-save"></i> Update Product');
            }
        });
    }

    function confirmBulkDelete() {
        Swal.fire({
            title: 'Are you sure?',
            text: `You are about to delete ${selectedLeads.length} lead(s). This action cannot be undone!`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#FC4438',
            confirmButtonText: 'Yes, delete them!',
            reverseButtons: true
        }).then((result) => {
            if (result.isConfirmed) {
                submitBulkDelete();
            }
        });
    }

    function submitBulkDelete() {
        const csrfToken = jQuery('meta[name="csrf-token"]').attr('content');

        jQuery.ajax({
            url: '/admin/leads/bulk-delete',
            method: 'DELETE',
            data: {
                _token: csrfToken,
                lead_ids: selectedLeads
            },
            success: function (response) {
                if (response.success) {
                    Swal.fire('Deleted!', response.message, 'success');
                    resetSelection();
                    window.loadLeadsNow();
                }
            },
            error: function (xhr) {
                showToast(xhr.responseJSON?.message || 'Error deleting leads', 'error');
            }
        });
    }

    function resetSelection() {
        selectedLeads = [];
        jQuery('.lead-checkbox, #select-all-leads').prop('checked', false).prop('indeterminate', false);
        jQuery('#selected-count').hide();
        jQuery('#bulk-reassign-btn, #bulk-assign-product-btn, #bulk-delete-btn').hide();
    }

    // Expose functions globally if needed
    window.bulkLeadOperations = {
        updateSelectedLeads: updateSelectedLeads,
        getSelectedLeads: function () {
            return selectedLeads;
        }
    };

})();
