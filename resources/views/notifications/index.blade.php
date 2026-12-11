@extends('layouts.app')
@section('title', 'Notifications — Campus Lost & Found')

@section('content')
<div class="max-w-3xl mx-auto space-y-5">
    <div class="flex items-end justify-between gap-4 border-b border-sand-300 pb-4">
        <div>
            <h1 class="font-heading text-2xl sm:text-3xl font-extrabold text-navy-900">Notifications</h1>
            <p class="text-sm text-slate-600 mt-0.5">Match alerts and claim updates for your reports.</p>
        </div>
        @if($notifications->total() > 0)
            <form method="POST" action="{{ route('notifications.readAll') }}">
                @csrf
                <button type="submit" class="btn-outline !py-1.5 !px-3.5 !text-xs">Mark all as read</button>
            </form>
        @endif
    </div>

    <div class="lf-card overflow-hidden divide-y divide-sand-200">
        @forelse($notifications as $notification)
            <div class="p-4 sm:p-5 flex items-start justify-between gap-4 {{ is_null($notification->read_at) ? 'bg-signal-50/50 border-l-4 border-l-signal-500' : '' }}">
                <div class="min-w-0">
                    <p class="text-sm font-semibold text-navy-900 leading-relaxed">{{ $notification->data['message'] ?? 'Notification' }}</p>
                    <p class="text-xs text-slate-500 mt-1">{{ $notification->created_at->diffForHumans() }}</p>
                </div>
                @if(is_null($notification->read_at))
                    <form method="POST" action="{{ route('notifications.read', $notification->id) }}" class="shrink-0">
                        @csrf
                        <button type="submit" class="btn-navy !py-1.5 !px-3 !text-xs">View</button>
                    </form>
                @endif
            </div>
        @empty
            <div class="p-12 text-center">
                <h3 class="font-heading text-lg font-bold text-navy-900">No notifications</h3>
                <p class="text-sm text-slate-600 mt-1">You're all caught up.</p>
            </div>
        @endforelse
    </div>

    <div>
        {{ $notifications->links() }}
    </div>
</div>
@endsection
