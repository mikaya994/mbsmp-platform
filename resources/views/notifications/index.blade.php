@extends('layouts.app')
@section('title', 'Notifications')
@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div class="text-secondary small">Internal notifications for your account.</div>
        <form method="POST" action="{{ route(auth()->user()->isSuperAdmin() ? 'superadmin.notifications.read-all' : 'admin.notifications.read-all') }}">
            @csrf
            <button class="btn btn-sm btn-outline-secondary"><i class="bi bi-check2-all me-1"></i>Mark all as read</button>
        </form>
    </div>
    <div class="card shadow-soft">
        <div class="list-group list-group-flush">
            @forelse ($notifications as $notification)
                <div class="list-group-item d-flex gap-3 align-items-start {{ $notification->read_at ? '' : 'bg-primary bg-opacity-10' }}">
                    <div class="stat-icon {{ $notification->read_at ? 'icon-teal' : 'icon-blue' }} flex-shrink-0" style="width:40px;height:40px;font-size:1.05rem"><i class="bi bi-bell"></i></div>
                    <div class="flex-grow-1">
                        <div class="d-flex justify-content-between gap-2">
                            <div class="fw-semibold">{{ $notification->title }}</div>
                            <div class="small text-secondary text-nowrap">{{ $notification->created_at?->diffForHumans() }}</div>
                        </div>
                        <div class="small text-secondary">{{ $notification->message }}</div>
                        <div class="mt-2 d-flex gap-2">
                            @if ($notification->action_url)
                                <form method="POST" action="{{ route(auth()->user()->isSuperAdmin() ? 'superadmin.notifications.read' : 'admin.notifications.read', $notification) }}">
                                    @csrf <button class="btn btn-sm btn-outline-primary">Open</button>
                                </form>
                            @endif
                            @unless ($notification->read_at)
                                <form method="POST" action="{{ route(auth()->user()->isSuperAdmin() ? 'superadmin.notifications.read' : 'admin.notifications.read', $notification) }}">
                                    @csrf <button class="btn btn-sm btn-light">Mark read</button>
                                </form>
                            @endunless
                        </div>
                    </div>
                </div>
            @empty
                <div class="empty-state"><i class="bi bi-bell-slash"></i><h5>No notifications</h5><p class="mb-0">You are all caught up.</p></div>
            @endforelse
        </div>
    </div>
    <div class="mt-3">{{ $notifications->links() }}</div>
@endsection
