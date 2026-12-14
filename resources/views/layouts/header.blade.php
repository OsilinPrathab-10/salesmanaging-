@php
    $user = auth()->user();
    $notifications = $user->unreadNotifications->whereIn('data.type', ['LEAD_ASSIGNED', 'LEAD_REASSIGNED']);
@endphp
<header class="tc-topbar">
    <div class="tc-topbar-start">
        <button class="tc-header-button tc-menu-toggle" type="button" aria-label="Open navigation"
                aria-controls="workspace-navigation" aria-expanded="false" data-navigation-toggle>
            <i class="fa-solid fa-bars" aria-hidden="true"></i>
        </button>
        <span class="tc-workspace-label">Sales workspace</span>
    </div>

    <div class="tc-topbar-actions">
        <button class="tc-header-button mode" type="button" aria-label="Toggle color mode" title="Toggle color mode">
            <i class="fa-regular fa-moon" aria-hidden="true"></i>
        </button>
        <div class="dropdown">
            <button class="tc-header-button position-relative" type="button" data-bs-toggle="dropdown"
                    aria-expanded="false" aria-label="Notifications" title="Notifications">
                <i class="fa-regular fa-bell" aria-hidden="true"></i>
                <span class="tc-notification-count" id="notification-count">{{ $notifications->count() }}</span>
            </button>
            <div class="dropdown-menu dropdown-menu-end tc-notifications">
                <div class="tc-notifications-header">
                    <strong>Notifications</strong>
                    <button type="button" class="btn btn-link btn-sm" id="mark-all-read">Mark all as read</button>
                </div>
                <ul class="list-unstyled mb-0" id="notification-list">
                    @forelse($notifications->take(10) as $notification)
                        <li>
                            <a href="{{ isset($notification->data['lead_id']) ? route('admin.leads.show', $notification->data['lead_id']) : '#' }}"
                               class="dropdown-item notification-item text-wrap" data-id="{{ $notification->id }}">
                                <strong>{{ $notification->data['title'] ?? 'New notification' }}</strong>
                                <small class="d-block">{{ $notification->data['body'] ?? '' }}</small>
                            </a>
                        </li>
                    @empty
                        <li class="px-3 py-2 text-muted">No new notifications</li>
                    @endforelse
                </ul>
            </div>
        </div>
        <div class="dropdown">
            <button class="tc-account" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Account menu">
                <span class="tc-avatar" aria-hidden="true">{{ str($user->name)->substr(0, 2)->upper() }}</span>
                <span class="tc-account-name">{{ $user->name }}</span>
                <i class="fa-solid fa-chevron-down" aria-hidden="true"></i>
            </button>
            <div class="dropdown-menu dropdown-menu-end">
                <a class="dropdown-item" href="{{ route('profile.edit') }}">Account settings</a>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button class="dropdown-item" type="submit">Sign out</button>
                </form>
            </div>
        </div>
    </div>
</header>

@push('scripts')
    <script>
        $('#mark-all-read').on('click', function () {
            $.post(@json(url('/api/notifications/mark-all-read')), { _token: @json(csrf_token()) })
                .done(function (response) {
                    if (response.success) {
                        $('#notification-count').text('0');
                        $('#notification-list').html('<li class="px-3 py-2 text-muted">No new notifications</li>');
                    }
                });
        });

        $(document).on('click', '.notification-item', function () {
            fetch(@json(url('/api/notifications')) + '/' + encodeURIComponent(this.dataset.id) + '/read', {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': @json(csrf_token()), 'Accept': 'application/json' },
                keepalive: true,
            }).catch(console.error);
        });
    </script>
@endpush
