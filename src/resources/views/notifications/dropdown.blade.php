@inject('notifications', 'HoangPhamDev\SimpleAdminGenerator\Services\AdminNotifications')

@php
    $admin = Auth::guard('admin')->user();
    $entries = $notifications->forAdmin($admin)->orderByDesc('id')->limit($notifications::DROPDOWN_LIMIT)->get();
    $unread = $notifications->forAdmin($admin)->whereNull('read_at')->count();
    $visibleUnread = $entries->whereNull('read_at')->count();
    $visibleIds = ['ids' => $entries->modelKeys()];
@endphp

<li id="sag-notifications" class="nav-item dropdown">
    <button type="button" class="btn nav-link" data-toggle="dropdown" aria-label="Notifications" aria-expanded="false">
        <i class="far fa-bell" aria-hidden="true"></i>
        <span class="badge badge-warning navbar-badge" data-unread-count @if(!$unread) hidden @endif>{{ $unread }}</span>
    </button>
    <div class="dropdown-menu dropdown-menu-lg dropdown-menu-right">
        <span class="dropdown-item dropdown-header">Notifications</span>
        @forelse ($entries as $entry)
            <div class="dropdown-divider"></div>
            <form method="POST" action="{{ route('sag.notifications.open', $entry->id) }}">
                @csrf
                <button type="submit" class="dropdown-item text-wrap text-break {{ $entry->read_at ? '' : 'font-weight-bold' }}">
                    {{ $entry->data['title'] }}
                    @if (($entry->data['route_name'] ?? null) === 'sag.orders.show' && $entry->created_at)
                        <time class="d-block small text-muted" datetime="{{ $entry->created_at->toIso8601String() }}"
                            title="{{ $entry->created_at->format('M j, Y H:i T') }}">{{ $entry->created_at->diffForHumans() }}</time>
                    @endif
                </button>
            </form>
        @empty
            <span class="dropdown-item-text text-muted">No notifications</span>
        @endforelse
        @if ($entries->isNotEmpty())
            <div class="dropdown-divider"></div>
            <div class="px-2 py-1 d-flex flex-wrap">
                <form method="POST" action="{{ URL::signedRoute('sag.notifications.read-all', $visibleIds) }}">
                    @csrf
                    <button class="btn btn-sm btn-link px-1" type="submit" @disabled(!$visibleUnread)>Mark all as read</button>
                </form>
                <form method="POST" action="{{ URL::signedRoute('sag.notifications.delete-read', $visibleIds) }}"
                    onsubmit="return confirm('Permanently delete the read notifications shown in this menu?')">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn-sm btn-link text-danger px-1" type="submit"
                        @disabled($visibleUnread === $entries->count())>Delete read notifications</button>
                </form>
            </div>
        @endif
        @if ((int) $admin->is_super_user === 1)
            <div class="dropdown-divider"></div>
            <a href="{{ route('sag.notifications.index') }}" class="dropdown-item dropdown-footer">Manage notifications</a>
        @endif
    </div>
</li>
