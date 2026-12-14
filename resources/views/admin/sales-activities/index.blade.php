@extends('layouts.master')

@section('title', 'Sales Activity Monitor')

@section('main_content')
    <div class="container-fluid">
        <div class="page-title">
            <div class="row">
                <div class="col-6">
                    <h3>Sales Watch</h3>
                </div>
                <div class="col-6">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}"><i data-feather="home"></i></a>
                        </li>
                        <li class="breadcrumb-item">Sales Team</li>
                        <li class="breadcrumb-item active">Sales Watch</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <div class="container-fluid">
        <div class="row">
            <!-- Left Sidebar: User Selection -->
            <div class="col-xl-3 col-md-4 box-col-4">
                <div class="card">
                    <div class="card-header pb-2">
                        <h6 class="mb-0">Select Sales User</h6>
                        <input type="text" class="form-control form-control-sm mt-3" id="user-search"
                            placeholder="Search user...">
                    </div>
                    <div class="card-body p-0">
                        <div class="user-list-container" style="max-height: 600px; overflow-y: auto;">
                            <ul class="list-group list-group-flush" id="user-list">
                                @foreach($users as $user)
                                    <li class="list-group-item list-group-item-action user-item" data-id="{{ $user->id }}"
                                        style="cursor: pointer; border-left: 3px solid transparent;">
                                        <div class="d-flex align-items-center">
                                            <div class="flex-shrink-0">
                                                @if($user->profile_image_url)
                                                    <img class="img-40 rounded-circle" src="{{ $user->profile_image_url }}"
                                                        alt="{{ $user->name }}">
                                                @else
                                                    <div
                                                        class="img-40 rounded-circle bg-primary d-flex align-items-center justify-content-center">
                                                        {{ strtoupper(substr($user->name, 0, 1)) }}
                                                    </div>
                                                @endif
                                            </div>
                                            <div class="flex-grow-1 ms-3">
                                                <h6 class="mb-0">{{ $user->name }}</h6>
                                                <small class="text-muted user-status">Offline</small>
                                                <!-- We can implement real-time status later with websockets/pusher if needed -->
                                            </div>
                                            <div class="flex-shrink-0">
                                                <i class="fa fa-chevron-right text-muted"></i>
                                            </div>
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Main Content: Timeline -->
            <div class="col-xl-9 col-md-8 box-col-8">
                <!-- Stats Bar -->
                <div class="row mb-3" id="stats-container" style="display: none;">
                    <div class="col-md-3 col-6">
                        <div class="card bg-primary text-white mb-3">
                            <div class="card-body p-3">
                                <h3 class="mb-0" id="stat-total">0</h3>
                                <small>Total Actions</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 col-6">
                        <div class="card bg-info text-white mb-3">
                            <div class="card-body p-3">
                                <h3 class="mb-0" id="stat-calls">0</h3>
                                <small>Calls Logged</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 col-6">
                        <div class="card bg-success text-white mb-3">
                            <div class="card-body p-3">
                                <h3 class="mb-0" id="stat-messages">0</h3>
                                <small>WhatsApp Sent</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 col-6">
                        <div class="card bg-warning text-white mb-3">
                            <div class="card-body p-3">
                                <h3 class="mb-0" id="stat-leads">0</h3>
                                <small>Leads Touched</small>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header pb-0 d-flex justify-content-between align-items-center">
                        <h5 id="timeline-title">Activity Timeline</h5>
                        <div>
                            <input type="date" class="form-control form-control-sm d-inline-block w-auto" id="activity-date"
                                value="{{ date('Y-m-d') }}">
                            <button class="btn btn-sm btn-light" id="refresh-timeline"><i
                                    class="fa fa-refresh"></i></button>
                        </div>
                    </div>
                    <div class="card-body">
                        <div id="timeline-loader" class="text-center py-5" style="display: none;">
                            <div class="spinner-border text-primary" role="status">
                                <span class="visually-hidden">Loading...</span>
                            </div>
                            <p class="mt-2 text-muted">Loading activities...</p>
                        </div>

                        <div id="empty-state" class="text-center py-5">
                            <img src="{{ asset('assets/images/dashboard/empty-state.png') }}" class="img-fluid mb-3"
                                style="max-height: 150px; opacity: 0.5;" alt="No User Selected">
                            <h6 class="text-muted">Select a user to view their activity timeline</h6>
                        </div>

                        <div class="activity-timeline" id="activity-timeline" style="display: none;">
                            <!-- Timeline items will be injected here -->
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <style>
        /* Custom Timeline Styles */
        .activity-timeline {
            position: relative;
            padding-left: 30px;
        }

        .activity-timeline::before {
            content: '';
            position: absolute;
            left: 10px;
            top: 0;
            bottom: 0;
            width: 2px;
            background: #f0f0f0;
        }

        .timeline-item {
            position: relative;
            margin-bottom: 25px;
        }

        .timeline-icon {
            position: absolute;
            left: -30px;
            width: 24px;
            height: 24px;
            border-radius: 50%;
            text-align: center;
            line-height: 24px;
            color: #fff;
            font-size: 10px;
            z-index: 1;
        }

        .timeline-content {
            background: #fff;
            border: 1px solid #f0f0f0;
            border-radius: 5px;
            padding: 15px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.02);
        }

        .timeline-time {
            font-size: 12px;
            color: #888;
            float: right;
        }

        .timeline-title {
            font-weight: 600;
            margin-bottom: 5px;
            color: #333;
        }

        .user-item.active {
            background-color: #f8f9fa;
            border-left-color: #7366ff !important;
        }
    </style>

    @push('scripts')
        <script>
            function showNotify(message, type) {
                $.notify({
                    message: message
                }, {
                    type: type,
                    allow_dismiss: true,
                    newest_on_top: true,
                    placement: {
                        from: 'top',
                        align: 'right'
                    },
                    offset: 20,
                    spacing: 10,
                    z_index: 1031,
                    delay: 3000,
                    timer: 1000,
                    animate: {
                        enter: 'animated fadeInRight',
                        exit: 'animated fadeOutRight'
                    }
                });
            }

            let selectedUserId = null;

            $(document).ready(function () {
                // User Search
                $('#user-search').on('keyup', function () {
                    let value = $(this).val().toLowerCase();
                    $('#user-list .user-item').filter(function () {
                        $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1)
                    });
                });

                // User Selection
                $('.user-item').on('click', function () {
                    $('.user-item').removeClass('active');
                    $(this).addClass('active');
                    selectedUserId = $(this).data('id');
                    let userName = $(this).find('h6').text();

                    $('#timeline-title').text(userName + "'s Timeline");
                    $('#empty-state').hide();
                    $('#stats-container').show();

                    fetchActivities();
                });

                // Date Change
                $('#activity-date').on('change', function () {
                    if (selectedUserId) fetchActivities();
                });

                // Refresh
                $('#refresh-timeline').on('click', function () {
                    if (selectedUserId) fetchActivities();
                });
            });

            function fetchActivities() {
                if (!selectedUserId) return;

                $('#activity-timeline').hide();
                $('#timeline-loader').show();

                const date = $('#activity-date').val();

                $.ajax({
                    url: "{{ route('admin.sales-activities.fetch') }}",
                    type: "POST", // Change to GET if preferred, but POST safer for params
                    data: {
                        _token: "{{ csrf_token() }}",
                        user_id: selectedUserId,
                        date: date
                    },
                    success: function (response) {
                        $('#timeline-loader').hide();
                        if (response.success) {
                            renderStats(response.stats);
                            renderTimeline(response.timeline);
                        }
                    },
                    error: function () {
                        $('#timeline-loader').hide();
                        showNotify('Failed to load activities', 'danger');
                    }
                });
            }

            function renderStats(stats) {
                $('#stat-total').text(stats.total_actions);
                $('#stat-calls').text(stats.calls);
                $('#stat-messages').text(stats.messages);
                $('#stat-leads').text(stats.leads_touched);
            }

            function renderTimeline(activities) {
                let html = '';

                if (activities.length === 0) {
                    html = '<div class="text-center py-4 text-muted">No activities found for this date.</div>';
                } else {
                    activities.forEach(function (item) {
                        html += `
                                    <div class="timeline-item">
                                        <div class="timeline-icon bg-${item.color}">
                                            <i class="fa ${item.icon}"></i>
                                        </div>
                                        <div class="timeline-content">
                                            <span class="timeline-time">${item.time}</span>
                                            <h6 class="timeline-title">${item.title}</h6>
                                            <p class="mb-1 text-muted small">${item.description}</p>
                                            <div class="mt-2">
                                                <a href="/admin/leads/${item.lead_id}" class="badge badge-light text-dark border">
                                                    <i class="fa fa-user me-1"></i> ${item.lead_name}
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                `;
                    });
                }

                $('#activity-timeline').html(html).fadeIn();
            }
        </script>
    @endpush
@endsection