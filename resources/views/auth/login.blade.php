@extends('layouts.app')
@section('title', 'Staff Login — Lost & Found Desk')

@section('content')
<div class="max-w-md mx-auto py-8">
    <div class="lf-card overflow-hidden">
        <div class="bg-navy-800 text-white px-6 py-6 sm:px-8 border-b-4 border-signal-500">
            <span class="text-[11px] font-bold uppercase tracking-wider text-amber-300">Authorized Personnel Only</span>
            <h1 class="font-heading text-2xl font-extrabold text-white mt-1">Staff / Admin Login</h1>
            <p class="text-xs text-slate-300 mt-1">Sign in to manage Lost &amp; Found inventory, matches, and reporter contacts.</p>
        </div>

        <div class="p-6 sm:p-8 bg-white">
            <form method="POST" action="{{ route('login') }}" class="space-y-4">
                @csrf

                <div>
                    <label for="email" class="block text-xs font-bold text-navy-900 mb-1.5">Staff Email</label>
                    <input type="email" name="email" id="email" value="{{ old('email') }}" required autofocus placeholder="Your email..."
                           class="lf-input @error('email') lf-input-error @enderror">
                    @error('email')
                        <p class="mt-1 text-xs font-semibold text-red-700">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label for="password" class="block text-xs font-bold text-navy-900">Password</label>
                        <a href="{{ route('password.request') }}" class="text-xs font-semibold text-signal-600 hover:underline">Forgot password?</a>
                    </div>
                    <input type="password" name="password" id="password" required placeholder="••••••••"
                           class="lf-input">
                </div>

                <div class="flex items-center">
                    <input type="checkbox" name="remember" id="remember" class="rounded border-sand-400 accent-navy-800 w-4 h-4">
                    <label for="remember" class="ml-2 text-xs font-medium text-slate-600">Remember me</label>
                </div>

                <button type="submit" class="btn-signal w-full !py-2.5">Sign In to Console</button>
            </form>

            <div class="mt-6 pt-5 border-t border-sand-200 text-center">
                <a href="{{ route('home') }}" class="text-xs font-bold text-navy-800 hover:text-signal-600">
                    ← Back to Public Report Form
                </a>
            </div>
        </div>
    </div>
</div>
@endsection
