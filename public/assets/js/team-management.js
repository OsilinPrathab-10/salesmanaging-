// Team Management JavaScript
// Handles AJAX operations for teams CRUD

function openCreateTeamModal() {
    $.ajax({
        url: '/admin/teams/create',
        method: 'GET',
        success: function (response) {
            if (response.success) {
                $('#team-modal-content').html(response.html);
                $('#teamModal').modal('show');

                // Bind form submit
                $('#create-team-form').on('submit', function (e) {
                    e.preventDefault();
                    createTeam();
                });
            }
        },
        error: function () {
            showToast('Error loading form', 'error');
        }
    });
}

function createTeam() {
    const formData = {
        name: $('#name').val(),
        description: $('#description').val(),
        team_lead_id: $('#team_lead_id').val() || null,
        members: $('#members').val() || [],
        is_active: $('#is_active').is(':checked') ? 1 : 0,
        _token: $('meta[name="csrf-token"]').attr('content')
    };

    $.ajax({
        url: '/admin/teams',
        method: 'POST',
        data: formData,
        success: function (response) {
            if (response.success) {
                $('#teamModal').modal('hide');
                showToast(response.message, 'success');
                loadTeams();
            }
        },
        error: function (xhr) {
            const errors = xhr.responseJSON?.errors;
            if (errors) {
                let errorMsg = Object.values(errors).flat().join('<br>');
                showToast(errorMsg, 'error');
            } else {
                showToast('Error creating team', 'error');
            }
        }
    });
}

function editTeam(teamId) {
    $.ajax({
        url: `/admin/teams/${teamId}/edit`,
        method: 'GET',
        success: function (response) {
            if (response.success) {
                $('#team-modal-content').html(response.html);
                $('#teamModal').modal('show');

                // Bind form submit
                $('#edit-team-form').on('submit', function (e) {
                    e.preventDefault();
                    updateTeam(teamId);
                });
            }
        },
        error: function () {
            showToast('Error loading form', 'error');
        }
    });
}

function updateTeam(teamId) {
    const formData = {
        name: $('#edit_name').val(),
        description: $('#edit_description').val(),
        team_lead_id: $('#edit_team_lead_id').val() || null,
        is_active: $('#edit_is_active').is(':checked') ? 1 : 0,
        _token: $('meta[name="csrf-token"]').attr('content'),
        _method: 'PUT'
    };

    $.ajax({
        url: `/admin/teams/${teamId}`,
        method: 'POST',
        data: formData,
        success: function (response) {
            if (response.success) {
                $('#teamModal').modal('hide');
                showToast(response.message, 'success');
                loadTeams();
            }
        },
        error: function (xhr) {
            const errors = xhr.responseJSON?.errors;
            if (errors) {
                let errorMsg = Object.values(errors).flat().join('<br>');
                showToast(errorMsg, 'error');
            } else {
                showToast('Error updating team', 'error');
            }
        }
    });
}

function viewTeam(teamId) {
    $.ajax({
        url: `/admin/teams/${teamId}`,
        method: 'GET',
        success: function (response) {
            if (response.success) {
                // Display team details in modal or redirect to details page
                const team = response.data;
                let html = `
                    <div class="modal-header">
                        <h5 class="modal-title">${team.name}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <p><strong>Description:</strong> ${team.description || 'N/A'}</p>
                        <p><strong>Team Lead:</strong> ${team.team_lead}</p>
                        <p><strong>Status:</strong> ${team.is_active ? 'Active' : 'Inactive'}</p>
                        <hr>
                        <h6>Team Members (${team.members.length})</h6>
                        <ul class="list-group">
                            ${team.members.map(m => `
                                <li class="list-group-item d-flex justify-content-between">
                                    <span>${m.name} <small>(${m.email})</small></span>
                                    <span class="badge badge-${m.role === 'lead' ? 'primary' : 'secondary'}">${m.role}</span>
                                </li>
                            `).join('')}
                        </ul>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    </div>
                `;
                $('#team-modal-content').html(html);
                $('#teamModal').modal('show');
            }
        },
        error: function () {
            showToast('Error loading team details', 'error');
        }
    });
}

function deleteTeam(teamId) {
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
                url: `/admin/teams/${teamId}`,
                method: 'POST',
                data: {
                    _token: $('meta[name="csrf-token"]').attr('content'),
                    _method: 'DELETE'
                },
                success: function (response) {
                    if (response.success) {
                        Swal.fire(
                            'Deleted!',
                            response.message,
                            'success'
                        );
                        loadTeams();
                    }
                },
                error: function (xhr) {
                    showToast(xhr.responseJSON?.message || 'Error deleting team', 'error');
                }
            });
        }
    });
}

function toggleTeamStatus(teamId) {
    $.ajax({
        url: `/admin/teams/${teamId}/toggle-status`,
        method: 'POST',
        data: {
            _token: $('meta[name="csrf-token"]').attr('content')
        },
        success: function (response) {
            if (response.success) {
                showToast(response.message, 'success');
                loadTeams();
            }
        },
        error: function () {
            showToast('Error updating status', 'error');
        }
    });
}

function openAddMemberModal(teamId) {
    currentTeamId = teamId;
    $('#add-member-team-id').val(teamId);

    // Load available members
    $.ajax({
        url: `/admin/teams/${teamId}/available-members`,
        method: 'GET',
        success: function (response) {
            if (response.success) {
                let options = '<option value="">Choose user...</option>';
                response.data.forEach(user => {
                    options += `<option value="${user.id}">${user.name} (${user.email})</option>`;
                });
                $('#add-member-user-id').html(options);
                $('#addMemberModal').modal('show');
            }
        }
    });

    // Bind form submit
    $('#add-member-form').off('submit').on('submit', function (e) {
        e.preventDefault();
        addMember(teamId);
    });
}

function addMember(teamId) {
    const formData = {
        user_id: $('#add-member-user-id').val(),
        role: $('#add-member-role').val(),
        _token: $('meta[name="csrf-token"]').attr('content')
    };

    $.ajax({
        url: `/admin/teams/${teamId}/members`,
        method: 'POST',
        data: formData,
        success: function (response) {
            if (response.success) {
                $('#addMemberModal').modal('hide');
                showToast(response.message, 'success');
                // Reload edit modal if open
                if ($('#teamModal').hasClass('show')) {
                    editTeam(teamId);
                }
            }
        },
        error: function (xhr) {
            showToast(xhr.responseJSON?.message || 'Error adding member', 'error');
        }
    });
}

function removeMember(teamId, userId) {
    Swal.fire({
        title: 'Are you sure?',
        text: "You want to remove this member from the team?",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#16C7F9',
        cancelButtonColor: '#FC4438',
        confirmButtonText: 'Yes, remove them!',
        cancelButtonText: 'No, cancel!',
        reverseButtons: true
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: `/admin/teams/${teamId}/members/${userId}`,
                method: 'POST',
                data: {
                    _token: $('meta[name="csrf-token"]').attr('content'),
                    _method: 'DELETE'
                },
                success: function (response) {
                    if (response.success) {
                        Swal.fire(
                            'Removed!',
                            response.message,
                            'success'
                        );
                        // Reload edit modal
                        editTeam(teamId);
                    }
                },
                error: function () {
                    showToast('Error removing member', 'error');
                }
            });
        }
    });
}

function showToast(message, type = 'success') {
    $.notify({
        title: type === 'success' ? 'Success' : type === 'error' ? 'Error' : 'Info',
        message: message
    }, {
        type: type === 'error' ? 'danger' : type,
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
}
