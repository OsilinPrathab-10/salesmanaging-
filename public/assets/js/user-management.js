// User Management JavaScript - AJAX Operations

// Open create user modal
window.openCreateUserModal = function () {
    $.ajax({
        url: '/admin/users/create',
        method: 'GET',
        success: function (response) {
            if (response.success) {
                $('#user-modal-content').html(response.html);
                $('#userModal').modal('show');
            }
        },
        error: function () {
            showToast('Error loading form', 'error');
        }
    });
}

// View user details
window.viewUser = function (id) {
    $.ajax({
        url: `/admin/users/${id}`,
        method: 'GET',
        success: function (response) {
            if (response.success) {
                $('#user-modal-content').html(response.html);
                $('#userModal').modal('show');
            }
        },
        error: function () {
            showToast('Error loading user details', 'error');
        }
    });
}

// Edit user
window.editUser = function (id) {
    $.ajax({
        url: `/admin/users/${id}/edit`,
        method: 'GET',
        success: function (response) {
            if (response.success) {
                $('#user-modal-content').html(response.html);
                $('#userModal').modal('show');
            }
        },
        error: function () {
            showToast('Error loading user', 'error');
        }
    });
}

// Delete user
window.deleteUser = function (id) {
    Swal.fire({
        title: 'Are you sure?',
        text: "You won't be able to revert this!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#16C7F9',
        cancelButtonColor: '#FC4438',
        confirmButtonText: 'Yes, delete it!',
        cancelButtonText: 'No, cancel!',
        reverseButtons: true
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: `/admin/users/${id}`,
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: function (response) {
                    if (response.success) {
                        Swal.fire(
                            'Deleted!',
                            response.message,
                            'success'
                        );
                        loadUsers(); // Reload the table
                    }
                },
                error: function (xhr) {
                    if (xhr.status === 400) {
                        showToast(xhr.responseJSON.message, 'error');
                    } else {
                        showToast('Error deleting user', 'error');
                    }
                }
            });
        }
    });
}

// Toggle user status
window.toggleUserStatus = function (id) {
    $.ajax({
        url: `/admin/users/${id}/toggle-status`,
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        },
        success: function (response) {
            if (response.success) {
                showToast(response.message, 'success');
                loadUsers(); // Reload the table
            }
        },
        error: function () {
            showToast('Error updating user status', 'error');
        }
    });
}

window.showToast = function (message, type = 'success') {
    $.notify({
        message: message
    }, {
        type: type === 'error' ? 'danger' : type,
        timer: 2000,
        placement: {
            from: 'top',
            align: 'right'
        },
        z_index: 10000,
    });
}
