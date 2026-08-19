@extends('layouts.app')
@section('title', 'Campus Lost & Found — Reuniting Lost Items on Campus')
@section('description', 'Official Campus Lost & Found platform. Easily report lost items, submit found items, and automatically match lost property.')

@section('content')
<div class="space-y-12">
    {{-- Hero Section --}}
    <div class="relative bg-gradient-to-r from-indigo-600 via-indigo-700 to-purple-700 rounded-3xl p-8 sm:p-12 lg:p-16 text-white overflow-hidden shadow-xl">
        <div class="absolute -top-24 -right-24 w-96 h-96 bg-white/10 rounded-full blur-3xl pointer-events-none"></div>
        <div class="absolute -bottom-24 -left-24 w-96 h-96 bg-purple-500/20 rounded-full blur-3xl pointer-events-none"></div>

        <div class="relative z-10 max-w-3xl">
            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-white/20 text-white backdrop-blur-sm mb-4">
                ✨ Powered by Smart AI Matching
            </span>
            <h1 class="text-3xl sm:text-5xl font-extrabold tracking-tight text-white mb-4 leading-tight">
                Lost something on campus? <br class="hidden sm:inline">We're here to help you find it.
            </h1>
            <p class="text-lg text-indigo-100 mb-8 max-w-2xl">
                The official campus Lost & Found platform. Search reports, report lost property, or submit items you found to reunite them with their rightful owners.
            </p>

            {{-- Quick Action Buttons --}}
            <div class="flex flex-wrap gap-4 mb-8">
                @auth
                    <a href="{{ route('reports.create') }}" class="inline-flex items-center px-6 py-3.5 text-sm font-semibold text-indigo-700 bg-white rounded-xl shadow-lg hover:bg-indigo-50 transition transform hover:-translate-y-0.5">
                        <svg class="w-5 h-5 mr-2 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                        Report a Lost or Found Item
                    </a>
                @else
                    <a href="{{ route('register') }}" class="inline-flex items-center px-6 py-3.5 text-sm font-semibold text-indigo-700 bg-white rounded-xl shadow-lg hover:bg-indigo-50 transition transform hover:-translate-y-0.5">
                        Get Started (Create Account)
                    </a>
                @endauth
                <a href="{{ route('anonymous.create') }}" class="inline-flex items-center px-6 py-3.5 text-sm font-semibold text-white bg-white/10 hover:bg-white/20 rounded-xl border border-white/20 backdrop-blur-sm transition">
                    Submit Anonymous Report
                </a>
            </div>

            {{-- Hero Search Bar --}}
            <form method="GET" action="{{ route('reports.index') }}" class="bg-white/10 p-2.5 rounded-2xl backdrop-blur-md border border-white/20 max-w-2xl">
                <div class="flex flex-col sm:flex-row gap-2">
                    <div class="flex-1 relative">
                        <input type="text" name="keyword" placeholder="Search by title, description, or location..."
                            class="w-full bg-white text-gray-900 rounded-xl px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-400 placeholder-gray-400">
                    </div>
                    <select name="category" class="bg-white text-gray-700 rounded-xl px-3 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-400">
                        <option value="">All Categories</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat }}">{{ ucfirst(str_replace('_', ' ', $cat)) }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="bg-indigo-900 hover:bg-indigo-950 text-white font-medium px-6 py-3 rounded-xl text-sm transition">
                        Search
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Impact Stats Grid --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-6">
        <div class="bg-white rounded-2xl p-6 border border-gray-100 shadow-sm text-center">
            <div class="w-12 h-12 bg-indigo-50 text-indigo-600 rounded-xl flex items-center justify-center mx-auto mb-3 text-xl">📦</div>
            <p class="text-3xl font-bold text-gray-900">{{ number_format($stats['total_reports']) }}</p>
            <p class="text-xs text-gray-500 font-medium mt-1">Total Reports Listed</p>
        </div>
        <div class="bg-white rounded-2xl p-6 border border-gray-100 shadow-sm text-center">
            <div class="w-12 h-12 bg-red-50 text-red-600 rounded-xl flex items-center justify-center mx-auto mb-3 text-xl">🔍</div>
            <p class="text-3xl font-bold text-gray-900">{{ number_format($stats['open_lost']) }}</p>
            <p class="text-xs text-gray-500 font-medium mt-1">Active Lost Items</p>
        </div>
        <div class="bg-white rounded-2xl p-6 border border-gray-100 shadow-sm text-center">
            <div class="w-12 h-12 bg-green-50 text-green-600 rounded-xl flex items-center justify-center mx-auto mb-3 text-xl">📍</div>
            <p class="text-3xl font-bold text-gray-900">{{ number_format($stats['open_found']) }}</p>
            <p class="text-xs text-gray-500 font-medium mt-1">Active Found Items</p>
        </div>
        <div class="bg-white rounded-2xl p-6 border border-gray-100 shadow-sm text-center">
            <div class="w-12 h-12 bg-emerald-50 text-emerald-600 rounded-xl flex items-center justify-center mx-auto mb-3 text-xl">🤝</div>
            <p class="text-3xl font-bold text-gray-900">{{ number_format($stats['reunited']) }}</p>
            <p class="text-xs text-gray-500 font-medium mt-1">Items Reunited</p>
        </div>
    </div>

    {{-- How It Works --}}
    <div class="bg-gray-50 rounded-2xl p-8 border border-gray-200/80">
        <h2 class="text-xl font-bold text-gray-900 text-center mb-8">How Campus Lost & Found Works</h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
            <div class="text-center space-y-3">
                <div class="w-12 h-12 bg-indigo-600 text-white rounded-2xl font-bold text-lg flex items-center justify-center mx-auto shadow-md">1</div>
                <h3 class="font-bold text-gray-900 text-base">Post a Report</h3>
                <p class="text-sm text-gray-600 leading-relaxed">Report an item you lost or found on campus with descriptions, location, and optional images.</p>
            </div>
            <div class="text-center space-y-3">
                <div class="w-12 h-12 bg-indigo-600 text-white rounded-2xl font-bold text-lg flex items-center justify-center mx-auto shadow-md">2</div>
                <h3 class="font-bold text-gray-900 text-base">Smart Automated Matching</h3>
                <p class="text-sm text-gray-600 leading-relaxed">Our 5-signal algorithm automatically checks categories, locations, dates, and keywords for potential matches.</p>
            </div>
            <div class="text-center space-y-3">
                <div class="w-12 h-12 bg-indigo-600 text-white rounded-2xl font-bold text-lg flex items-center justify-center mx-auto shadow-md">3</div>
                <h3 class="font-bold text-gray-900 text-base">Safely Claim & Reunite</h3>
                <p class="text-sm text-gray-600 leading-relaxed">Submit verification details to claim your item and coordinate safe pickup on campus.</p>
            </div>
        </div>
    </div>

    {{-- Recent Lost Items --}}
    @if($recentLost->isNotEmpty())
        <div class="space-y-4">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-xl font-bold text-gray-900">Recently Reported Lost</h2>
                    <p class="text-xs text-gray-500">Items recently lost by students and staff</p>
                </div>
                <a href="{{ route('reports.index', ['type' => 'lost']) }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-700">View all lost items →</a>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                @foreach($recentLost as $report)
                    <a href="{{ route('reports.show', $report) }}" class="block bg-white rounded-xl shadow-sm border border-gray-200 hover:shadow-md hover:border-indigo-200 transition group p-5">
                        <div class="flex items-center gap-2 mb-2">
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-red-100 text-red-800">Lost</span>
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-gray-100 text-gray-700">{{ ucfirst(str_replace('_', ' ', $report->category)) }}</span>
                        </div>
                        <h3 class="font-semibold text-gray-900 group-hover:text-indigo-600 transition mb-1 text-sm line-clamp-1">{{ $report->title }}</h3>
                        <p class="text-xs text-gray-500 mb-3 line-clamp-2">{{ $report->description }}</p>
                        <div class="flex items-center justify-between text-xs text-gray-400">
                            <span>📍 {{ Str::limit($report->location, 18) }}</span>
                            <span>{{ $report->date_occurred->format('M d') }}</span>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Recent Found Items --}}
    @if($recentFound->isNotEmpty())
        <div class="space-y-4">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-xl font-bold text-gray-900">Recently Found Items</h2>
                    <p class="text-xs text-gray-500">Items picked up around campus waiting for their owner</p>
                </div>
                <a href="{{ route('reports.index', ['type' => 'found']) }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-700">View all found items →</a>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                @foreach($recentFound as $report)
                    <a href="{{ route('reports.show', $report) }}" class="block bg-white rounded-xl shadow-sm border border-gray-200 hover:shadow-md hover:border-indigo-200 transition group p-5">
                        <div class="flex items-center gap-2 mb-2">
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-green-100 text-green-800">Found</span>
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-gray-100 text-gray-700">{{ ucfirst(str_replace('_', ' ', $report->category)) }}</span>
                        </div>
                        <h3 class="font-semibold text-gray-900 group-hover:text-indigo-600 transition mb-1 text-sm line-clamp-1">{{ $report->title }}</h3>
                        <p class="text-xs text-gray-500 mb-3 line-clamp-2">{{ $report->description }}</p>
                        <div class="flex items-center justify-between text-xs text-gray-400">
                            <span>📍 {{ Str::limit($report->location, 18) }}</span>
                            <span>{{ $report->date_occurred->format('M d') }}</span>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    @endif
</div>
@endsection
