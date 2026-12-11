@extends('layouts.app')
@section('title', 'Profile — Campus Lost & Found')

@section('content')
<div class="max-w-lg mx-auto space-y-5">
    <div class="border-b border-sand-300 pb-4">
        <h1 class="font-heading text-2xl font-extrabold text-navy-900">Profile Settings</h1>
        <p class="text-sm text-slate-600 mt-0.5">Update your account name and email address.</p>
    </div>

    <div class="lf-card p-6 sm:p-8">
        <form method="POST" action="{{ route('profile.update') }}" class="space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label for="name" class="block text-xs font-bold text-navy-900 mb-1.5">Name</label>
                <input type="text" name="name" id="name" value="{{ old('name', $user->name) }}" required
                       class="lf-input @error('name') lf-input-error @enderror">
                @error('name')
                    <p class="mt-1 text-xs font-semibold text-red-700">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="email" class="block text-xs font-bold text-navy-900 mb-1.5">Email</label>
                <input type="email" name="email" id="email" value="{{ old('email', $user->email) }}" required
                       class="lf-input @error('email') lf-input-error @enderror">
                @error('email')
                    <p class="mt-1 text-xs font-semibold text-red-700">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit" class="btn-signal w-full !py-2.5">Update Profile</button>
        </form>

        <div class="mt-6 pt-5 border-t border-sand-200 flex items-center justify-between text-xs">
            <span class="font-semibold text-slate-500">Password &amp; Security</span>
            <a href="{{ route('password.change') }}" class="font-bold text-navy-800 hover:text-signal-600">Change Password →</a>
        </div>
    </div>
</div>
@endsection
