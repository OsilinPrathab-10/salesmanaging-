// Lead Block and Report Functionality
// Add this code to the @push('scripts') section in leads/index.blade.php

// Toggle Proper Lead Status
window.toggleProperLead = function (leadId) {
    jQuery.ajax({
        url: `/admin/leads/${leadId}/toggle-proper`,
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': jQuery('meta[name="csrf-token"]').attr('content')
        },
        success: function (response) {
            if (response.success) {
                showToast(response.message, 'success');
                // Check if we are in lead details page or lead list
                if (typeof loadLeadsNow === 'function') {
                    loadLeadsNow(); // Reload table if in list
                } else {
                    location.reload(); // Reload page (show page or fallback)
                }
            }
        },
        error: function (xhr) {
            const message = xhr.responseJSON?.message || 'Failed to update lead status';
            showToast(message, 'danger');
        }
    });
};


// Block Lead Function
window.blockLead = function (leadId) {
    jQuery('#block-lead-id').val(leadId);
    jQuery('#block-reason').val('');
    jQuery('#blockModal').modal('show');
};

// Unblock Lead Function
window.unblockLead = function (leadId) {
    if (!confirm('Are you sure you want to unblock this lead?')) {
        return;
    }

    jQuery.ajax({
        url: `/admin/leads/${leadId}/unblock`,
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': jQuery('meta[name="csrf-token"]').attr('content')
        },
        success: function (response) {
            if (response.success) {
                showToast(response.message, 'success');
                loadLeadsNow(); // Reload table
            }
        },
        error: function (xhr) {
            const message = xhr.responseJSON?.message || 'Failed to unblock lead';
            showToast(message, 'danger');
        }
    });
};

// Report Lead Function
window.reportLead = function (leadId) {
    jQuery('#report-lead-id').val(leadId);
    jQuery('#report-reason').val('');
    jQuery('#reportModal').modal('show');
};

// Unreport Lead Function
window.unreportLead = function (leadId) {
    if (!confirm('Are you sure you want to clear the report on this lead?')) {
        return;
    }

    jQuery.ajax({
        url: `/admin/leads/${leadId}/unreport`,
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': jQuery('meta[name="csrf-token"]').attr('content')
        },
        success: function (response) {
            if (response.success) {
                showToast(response.message, 'success');
                loadLeadsNow(); // Reload table
            }
        },
        error: function (xhr) {
            const message = xhr.responseJSON?.message || 'Failed to clear report';
            showToast(message, 'danger');
        }
    });
};

// Block Form Submit Handler
jQuery(document).ready(function () {
    jQuery('#block-form').on('submit', function (e) {
        e.preventDefault();
        const leadId = jQuery('#block-lead-id').val();
        const reason = jQuery('#block-reason').val();

        jQuery.ajax({
            url: `/admin/leads/${leadId}/block`,
            method: 'POST',
            data: { reason: reason },
            headers: {
                'X-CSRF-TOKEN': jQuery('meta[name="csrf-token"]').attr('content')
            },
            success: function (response) {
                if (response.success) {
                    jQuery('#blockModal').modal('hide');
                    showToast(response.message, 'success');
                    loadLeadsNow(); // Reload table
                }
            },
            error: function (xhr) {
                const message = xhr.responseJSON?.message || 'Failed to block lead';
                showToast(message, 'danger');
            }
        });
    });

    // Report Form Submit Handler
    jQuery('#report-form').on('submit', function (e) {
        e.preventDefault();
        const leadId = jQuery('#report-lead-id').val();
        const reason = jQuery('#report-reason').val();

        jQuery.ajax({
            url: `/admin/leads/${leadId}/report`,
            method: 'POST',
            data: { reason: reason },
            headers: {
                'X-CSRF-TOKEN': jQuery('meta[name="csrf-token"]').attr('content')
            },
            success: function (response) {
                if (response.success) {
                    jQuery('#reportModal').modal('hide');
                    showToast(response.message, 'success');
                    loadLeadsNow(); // Reload table
                }
            },
            error: function (xhr) {
                const message = xhr.responseJSON?.message || 'Failed to report lead';
                showToast(message, 'danger');
            }
        });
    });
});

// Toast notification helper using Cuba template's $.notify()
function showToast(message, type = 'success') {
    if (typeof $.notify === 'function') {
        $.notify({
            title: type === 'success' ? 'Success' : type === 'danger' || type === 'error' ? 'Error' : 'Info',
            message: message
        }, {
            type: type === 'error' || type === 'danger' ? 'danger' : type,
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
            offset: {
                x: 30,
                y: 30
            },
            delay: 1000,
            z_index: 10000,
            animate: {
                enter: 'animated bounceInDown',
                exit: 'animated bounceOutUp'
            }
        });
    } else {
        alert(message);
    }
}
