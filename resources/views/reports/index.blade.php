@extends('layouts.app')
@section('title', 'Browse Reports — Campus Lost & Found')
@section('description', 'Search and browse lost and found items on campus')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <h1 class="text-2xl font-bold text-gray-900">Lost & Found Reports</h1>
        <div class="flex gap-2">
            @auth
                <a href="{{ route('reports.create') }}" class="inline-flex items-center px-4 py-2 text-sm font-medium text-white bg-indigo-600 rounded-lg hover:bg-indigo-700 transition">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    Report Item
                </a>
            @endauth
            <a href="{{ route('anonymous.create') }}" class="inline-flex items-center px-4 py-2 text-sm font-medium text-indigo-600 bg-indigo-50 rounded-lg hover:bg-indigo-100 transition">
                Anonymous Report
            </a>
        </div>
    </div>

    {{-- Search & Filter Form --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
        <form method="GET" action="{{ route('reports.index') }}" class="space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div>
                    <label for="keyword" class="block text-xs font-medium text-gray-500 mb-1">Keyword</label>
                    <input type="text" name="keyword" id="keyword" value="{{ $filters['keyword'] ?? '' }}" placeholder="Search..."
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none">
                </div>
                <div>
                    <label for="type" class="block text-xs font-medium text-gray-500 mb-1">Type</label>
                    <select name="type" id="type" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none">
                        <option value="">All Types</option>
                        <option value="lost" {{ ($filters['type'] ?? '') === 'lost' ? 'selected' : '' }}>Lost</option>
                        <option value="found" {{ ($filters['type'] ?? '') === 'found' ? 'selected' : '' }}>Found</option>
                    </select>
                </div>
                <div>
                    <label for="category" class="block text-xs font-medium text-gray-500 mb-1">Category</label>
                    <select name="category" id="category" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none">
                        <option value="">All Categories</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat }}" {{ ($filters['category'] ?? '') === $cat ? 'selected' : '' }}>{{ ucfirst(str_replace('_', ' ', $cat)) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="status" class="block text-xs font-medium text-gray-500 mb-1">Status</label>
                    <select name="status" id="status" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none">
                        <option value="">All Statuses</option>
                        @foreach(\App\Models\Report::STATUSES as $status)
                            <option value="{{ $status }}" {{ ($filters['status'] ?? '') === $status ? 'selected' : '' }}>{{ ucfirst($status) }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label for="location" class="block text-xs font-medium text-gray-500 mb-1">Location</label>
                    <input type="text" name="location" id="location" value="{{ $filters['location'] ?? '' }}" placeholder="e.g. Library"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none">
                </div>
                <div>
                    <label for="date_from" class="block text-xs font-medium text-gray-500 mb-1">Date From</label>
                    <input type="date" name="date_from" id="date_from" value="{{ $filters['date_from'] ?? '' }}"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none">
                </div>
                <div>
                    <label for="date_to" class="block text-xs font-medium text-gray-500 mb-1">Date To</label>
                    <input type="date" name="date_to" id="date_to" value="{{ $filters['date_to'] ?? '' }}"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none">
                </div>
            </div>
            <div class="flex items-center gap-3">
                <button type="submit" class="inline-flex items-center px-4 py-2 text-sm font-medium text-white bg-indigo-600 rounded-lg hover:bg-indigo-700 transition">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    Search
                </button>
                <a href="{{ route('reports.index') }}" class="text-sm text-gray-500 hover:text-gray-700">Clear filters</a>
            </div>
        </form>
    </div>

    {{-- Results --}}
    @if($reports->isEmpty())
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-12 text-center">
            <svg class="w-16 h-16 mx-auto text-gray-300 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <h3 class="text-lg font-medium text-gray-600 mb-1">No reports found</h3>
            <p class="text-sm text-gray-500">Try adjusting your filters or create a new report.</p>
        </div>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach($reports as $report)
                <a href="{{ route('reports.show', $report) }}" class="block bg-white rounded-xl shadow-sm border border-gray-200 hover:shadow-md hover:border-indigo-200 transition group">
                    @if($report->image_path)
                        <div class="h-40 overflow-hidden rounded-t-xl">
                            <img src="{{ Storage::url($report->image_path) }}" alt="{{ $report->title }}" class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                        </div>
                    @endif
                    <div class="p-5">
                        <div class="flex items-center gap-2 mb-2">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $report->type === 'lost' ? 'bg-red-100 text-red-800' : 'bg-green-100 text-green-800' }}">
                                {{ ucfirst($report->type) }}
                            </span>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-700">
                                {{ ucfirst(str_replace('_', ' ', $report->category)) }}
                            </span>
                            @if($report->is_anonymous)
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-purple-100 text-purple-700">Anonymous</span>
                            @endif
                        </div>
                        <h3 class="font-semibold text-gray-900 group-hover:text-indigo-600 transition mb-1">{{ Str::limit($report->title, 50) }}</h3>
                        <p class="text-sm text-gray-500 mb-3">{{ Str::limit($report->description, 100) }}</p>
                        <div class="flex items-center justify-between text-xs text-gray-400">
                            <span>📍 {{ Str::limit($report->location, 25) }}</span>
                            <span>{{ $report->date_occurred->format('M d, Y') }}</span>
                        </div>
                        <div class="flex items-center justify-between mt-2 text-xs">
                            <span class="text-gray-400">by {{ $report->is_anonymous ? 'Anonymous' : ($report->user->name ?? 'Unknown') }}</span>
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium
                                {{ $report->status === 'open' ? 'bg-blue-50 text-blue-700' : '' }}
                                {{ $report->status === 'claimed' ? 'bg-yellow-50 text-yellow-700' : '' }}
                                {{ $report->status === 'resolved' ? 'bg-green-50 text-green-700' : '' }}
                                {{ $report->status === 'closed' ? 'bg-gray-100 text-gray-500' : '' }}
                            ">{{ ucfirst($report->status) }}</span>
                        </div>
                    </div>
                </a>
            @endforeach
        </div>

        <div class="mt-6">
            {{ $reports->links() }}
        </div>
    @endif
</div>
@endsection
