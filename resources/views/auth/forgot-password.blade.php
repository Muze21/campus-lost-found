@extends('layouts.app')
@section('title', 'Forgot Password — Campus Lost & Found')

@section('content')
<div class="max-w-md mx-auto py-6">
    <div class="lf-card p-6 sm:p-8">
        <h1 class="font-heading text-2xl font-extrabold text-navy-900 mb-1">Reset Password</h1>
        <p class="text-sm text-slate-600 mb-6">Enter your campus email and we'll send you a link to reset your password.</p>

        <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
            @csrf

            <div>
                <label for="email" class="block text-xs font-bold text-navy-900 mb-1.5">Email Address</label>
                <input type="email" name="email" id="email" value="{{ old('email') }}" required autofocus placeholder="you@campus.edu"
                       class="lf-input @error('email') lf-input-error @enderror">
                @error('email')
                    <p class="mt-1 text-xs font-semibold text-red-700">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit" class="btn-signal w-full !py-2.5">Send Reset Link</button>
        </form>

        <p class="mt-6 pt-5 border-t border-sand-200 text-center text-xs font-semibold text-slate-600">
            Remember your password?
            <a href="{{ route('login') }}" class="font-bold text-navy-800 hover:text-signal-600 underline">Back to Sign In</a>
        </p>
    </div>
</div>
@endsection
