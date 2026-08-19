@extends('layouts.app')
@section('title', 'Notifications — Campus Lost & Found')

@section('content')
<div class="max-w-3xl mx-auto space-y-4">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold text-gray-900">Notifications</h1>
        @if($notifications->total() > 0)
            <form method="POST" action="{{ route('notifications.readAll') }}">
                @csrf
                <button type="submit" class="text-sm text-indigo-600 hover:text-indigo-700 font-medium">Mark all as read</button>
            </form>
        @endif
    </div>

    @forelse($notifications as $notification)
        <div class="bg-white rounded-xl shadow-sm border {{ is_null($notification->read_at) ? 'border-indigo-200 bg-indigo-50/30' : 'border-gray-200' }} p-5">
            <div class="flex items-start justify-between">
                <div class="flex-1">
                    <p class="text-sm text-gray-800">{{ $notification->data['message'] ?? 'Notification' }}</p>
                    <p class="text-xs text-gray-500 mt-1">{{ $notification->created_at->diffForHumans() }}</p>
                </div>
                @if(is_null($notification->read_at))
                    <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                        @csrf
                        <button type="submit" class="text-xs text-indigo-600 hover:text-indigo-700 font-medium px-3 py-1 bg-indigo-50 rounded-lg">View</button>
                    </form>
                @endif
            </div>
        </div>
    @empty
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-12 text-center">
            <svg class="w-16 h-16 mx-auto text-gray-300 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
            <h3 class="text-lg font-medium text-gray-600 mb-1">No notifications</h3>
            <p class="text-sm text-gray-500">You're all caught up!</p>
        </div>
    @endforelse

    <div class="mt-4">
        {{ $notifications->links() }}
    </div>
</div>
@endsection
