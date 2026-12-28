@if(auth()->user()->hasPermission('notifications.view'))
    <a href="{{ route('notifications.index') }}"
       class="dashboard-top-action"
       aria-label="Notifications{{ $unreadNotificationCount > 0 ? ', '.$unreadNotificationCount.' unread' : '' }}">
        <x-ui-icon name="bell" />
        @if($unreadNotificationCount > 0)
            <span class="notification-badge" aria-hidden="true">
                {{ $unreadNotificationCount > 99 ? '99+' : $unreadNotificationCount }}
            </span>
        @endif
    </a>
@endif

@if(auth()->user()->hasPermission('profile.view'))
    <a href="{{ route('profile.edit') }}"
       class="dashboard-user-avatar"
       aria-label="Open profile for {{ auth()->user()->name }}">
        {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
    </a>
@else
    <span class="dashboard-user-avatar" aria-label="Signed in as {{ auth()->user()->name }}">
        {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
    </span>
@endif
