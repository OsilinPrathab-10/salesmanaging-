// Lead Management JavaScript - AJAX Operations

// Open create lead modal
function openCreateLeadModal() {
    $.ajax({
        url: '/admin/leads/create',
        method: 'GET',
        success: function (response) {
            if (response.success) {
                $('#lead-modal-content').html(response.html);
                $('#leadModal').modal('show');
            }
        },
        error: function () {
            showToast('Error loading form', 'error');
        }
    });
}

// Open import lead modal
function openImportLeadModal() {
    $.ajax({
        url: '/admin/leads-import/form',
        method: 'GET',
        success: function (response) {
            if (response.success) {
                $('#lead-modal-content').html(response.html);
                $('#leadModal').modal('show');
            }
        },
        error: function () {
            showToast('Error loading import form', 'error');
        }
    });
}

// Edit lead
function editLead(id) {
    $.ajax({
        url: `/admin/leads/${id}/edit`,
        method: 'GET',
        success: function (response) {
            if (response.success) {
                $('#lead-modal-content').html(response.html);
                $('#leadModal').modal('show');
            }
        },
        error: function () {
            showToast('Error loading lead', 'error');
        }
    });
}

// View lead details — full page navigation (no AJAX flicker)
function viewLead(id) {
    window.location.href = '/admin/leads/' + id;
}

// Reassign lead
function reassignLead(id) {
    $('#reassign-lead-id').val(id);
    $('#reassignModal').modal('show');
}

// Delete a lead from the table or its details page.
function deleteLead(id) {
    Swal.fire({
        title: 'Delete this lead?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#a92e3a',
        confirmButtonText: 'Delete lead',
        cancelButtonText: 'Cancel',
        reverseButtons: true
    }).then((result) => {
        if (!result.isConfirmed) return;

        $.ajax({
            url: `/admin/leads/${id}`,
            method: 'DELETE',
            headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
            success(response) {
                Swal.fire('Lead deleted', response.message, 'success');
                if (typeof window.loadLeadsNow === 'function') {
                    window.loadLeadsNow();
                } else {
                    window.location.assign('/admin/leads');
                }
            },
            error(xhr) {
                Swal.fire('Could not delete lead', xhr.responseJSON?.message || 'Please try again.', 'error');
            }
        });
    });
}

// Load users for filters and reassignment
function loadUsers(callback) {
    const currentFilterVal = jQuery('#filter-assigned').val();

    jQuery.ajax({
        url: '/admin/users/list',
        method: 'GET',
        success: function (response) {
            if (response.success) {
                let options = '<option value="">All Users</option>';
                response.data.forEach(function (user) {
                    options += `<option value="${user.id}">${user.name}</option>`;
                });
                jQuery('#filter-assigned').html(options);
                jQuery('#reassign-to-user').html(options.replace('All Users', 'Select User'));

                // If there were existing selections (e.g. from URL params or state), re-apply them
                if (currentFilterVal && currentFilterVal.length > 0) {
                    jQuery('#filter-assigned').val(currentFilterVal).trigger('change.select2');
                } else {
                    jQuery('#filter-assigned').trigger('change.select2');
                }

                if (typeof callback === 'function') callback(response.data);
            }
        },
        error: function (xhr, status, error) {
            console.error('Error loading users:', error);
            if (typeof callback === 'function') callback(null);
        }
    });
}

// Handle reassignment form submission
$(document).on('submit', '#reassign-form', function (e) {
    e.preventDefault();

    let leadId = $('#reassign-lead-id').val();
    let data = {
        to_user_id: $('#reassign-to-user').val(),
        reason: $('#reassign-reason').val()
    };

    $.ajax({
        url: `/admin/leads/${leadId}/reassign`,
        method: 'POST',
        data: data,
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        },
        success: function (response) {
            if (response.success) {
                $('#reassignModal').modal('hide');
                showToast(response.message, 'success');
                window.loadLeadsNow(); // Stay on current page
                if ($('#leads-detail-view').is(':visible')) {
                    closeLeadDetail();
                }
            }
        },
        error: function (xhr) {
            console.error('Reassign error:', xhr);
            if (xhr.status === 422) {
                let errors = xhr.responseJSON?.errors;
                if (errors) {
                    let errorMsg = Object.values(errors).flat().join('<br>');
                    showToast(errorMsg, 'error');
                } else {
                    showToast(xhr.responseJSON?.message || 'Validation error', 'error');
                }
            } else {
                let errorMsg = xhr.responseJSON?.message || 'Error reassigning lead';
                showToast(errorMsg, 'error');
            }
        }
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
        // Fallback for when $.notify is not available
        console.log('Toast:', type, message);
        alert(message);
    }
}
