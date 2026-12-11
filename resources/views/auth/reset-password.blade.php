@extends('layouts.app')
@section('title', 'Set New Password — Campus Lost & Found')

@section('content')
<div class="max-w-md mx-auto py-6">
    <div class="lf-card p-6 sm:p-8">
        <h1 class="font-heading text-2xl font-extrabold text-navy-900 mb-1">Set New Password</h1>
        <p class="text-sm text-slate-600 mb-6">Choose a strong new password for your account.</p>

        <form method="POST" action="{{ route('password.store') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <div>
                <label for="email" class="block text-xs font-bold text-navy-900 mb-1.5">Email Address</label>
                <input type="email" name="email" id="email" value="{{ old('email', $email) }}" required
                       class="lf-input @error('email') lf-input-error @enderror">
                @error('email')
                    <p class="mt-1 text-xs font-semibold text-red-700">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="block text-xs font-bold text-navy-900 mb-1.5">New Password</label>
                <input type="password" name="password" id="password" required placeholder="••••••••"
                       class="lf-input @error('password') lf-input-error @enderror">
                @error('password')
                    <p class="mt-1 text-xs font-semibold text-red-700">{{ $message }}</p>
                @enderror
                <p class="mt-1 text-xs text-slate-500">At least 8 characters with letters and numbers</p>
            </div>

            <div>
                <label for="password_confirmation" class="block text-xs font-bold text-navy-900 mb-1.5">Confirm New Password</label>
                <input type="password" name="password_confirmation" id="password_confirmation" required placeholder="••••••••"
                       class="lf-input">
            </div>

            <button type="submit" class="btn-signal w-full !py-2.5">Reset Password</button>
        </form>
    </div>
</div>
@endsection
