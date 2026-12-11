@extends('layouts.app')
@section('title', 'Register — Campus Lost & Found')

@section('content')
<div class="max-w-4xl mx-auto py-4">
    <div class="lf-card overflow-hidden grid grid-cols-1 md:grid-cols-12">
        {{-- Left Heritage Info Column --}}
        <div class="md:col-span-5 bg-navy-800 text-white p-7 sm:p-8 flex flex-col justify-between">
            <div class="space-y-4">
                <h1 class="font-heading text-2xl sm:text-3xl font-extrabold leading-tight">
                    Create a Campus Account
                </h1>
                <p class="text-sm text-slate-300 leading-relaxed">
                    Get photo uploads, automated match notifications, and full control over your lost and found reports.
                </p>
            </div>

            <div class="mt-8 pt-6 border-t border-navy-700 text-xs font-semibold">
                <a href="{{ route('anonymous.create') }}" class="text-signal-100 hover:text-white">
                    Prefer not to register? Submit an anonymous report →
                </a>
            </div>
        </div>

        {{-- Right Register Form --}}
        <div class="md:col-span-7 p-7 sm:p-9 bg-white">
            <h2 class="font-heading text-2xl font-extrabold text-navy-900 mb-1">Register</h2>
            <p class="text-sm text-slate-600 mb-6">Fill in your details below.</p>

            <form method="POST" action="{{ route('register') }}" class="space-y-4">
                @csrf

                <div>
                    <label for="name" class="block text-xs font-bold text-navy-900 mb-1.5">Full Name</label>
                    <input type="text" name="name" id="name" value="{{ old('name') }}" required autofocus placeholder="Jane Doe"
                           class="lf-input @error('name') lf-input-error @enderror">
                    @error('name')
                        <p class="mt-1 text-xs font-semibold text-red-700">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="email" class="block text-xs font-bold text-navy-900 mb-1.5">Email</label>
                    <input type="email" name="email" id="email" value="{{ old('email') }}" required placeholder="you@campus.edu"
                           class="lf-input @error('email') lf-input-error @enderror">
                    @error('email')
                        <p class="mt-1 text-xs font-semibold text-red-700">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="block text-xs font-bold text-navy-900 mb-1.5">Password</label>
                    <input type="password" name="password" id="password" required placeholder="••••••••"
                           class="lf-input @error('password') lf-input-error @enderror">
                    @error('password')
                        <p class="mt-1 text-xs font-semibold text-red-700">{{ $message }}</p>
                    @enderror
                    <p class="mt-1 text-xs text-slate-500">At least 8 characters with letters and numbers</p>
                </div>

                <div>
                    <label for="password_confirmation" class="block text-xs font-bold text-navy-900 mb-1.5">Confirm Password</label>
                    <input type="password" name="password_confirmation" id="password_confirmation" required placeholder="••••••••"
                           class="lf-input">
                </div>

                <button type="submit" class="btn-signal w-full !py-2.5">Create Account</button>
            </form>

            <p class="mt-6 pt-5 border-t border-sand-200 text-center text-sm text-slate-600">
                Already have an account?
                <a href="{{ route('login') }}" class="font-bold text-navy-800 hover:text-signal-600 underline">Sign in</a>
            </p>
        </div>
    </div>
</div>
@endsection
