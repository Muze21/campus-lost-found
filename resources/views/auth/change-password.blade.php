@extends('layouts.app')
@section('title', 'Change Password — Campus Lost & Found')

@section('content')
<div class="max-w-lg mx-auto space-y-5">
    <div class="border-b border-sand-300 pb-4 flex items-end justify-between gap-4">
        <div>
            <h1 class="font-heading text-2xl font-extrabold text-navy-900">Change Password</h1>
            <p class="text-sm text-slate-600 mt-0.5">Update your account password.</p>
        </div>
        <a href="{{ route('profile') }}" class="text-xs font-bold text-navy-800 hover:text-signal-600">← Profile</a>
    </div>

    <div class="lf-card p-6 sm:p-8">
        <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label for="current_password" class="block text-xs font-bold text-navy-900 mb-1.5">Current Password</label>
                <input type="password" name="current_password" id="current_password" required
                       class="lf-input @error('current_password') lf-input-error @enderror">
                @error('current_password')
                    <p class="mt-1 text-xs font-semibold text-red-700">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="block text-xs font-bold text-navy-900 mb-1.5">New Password</label>
                <input type="password" name="password" id="password" required
                       class="lf-input @error('password') lf-input-error @enderror">
                @error('password')
                    <p class="mt-1 text-xs font-semibold text-red-700">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password_confirmation" class="block text-xs font-bold text-navy-900 mb-1.5">Confirm New Password</label>
                <input type="password" name="password_confirmation" id="password_confirmation" required
                       class="lf-input">
            </div>

            <button type="submit" class="btn-signal w-full !py-2.5">Change Password</button>
        </form>
    </div>
</div>
@endsection
