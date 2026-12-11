@extends('layouts.app')
@section('title', 'Browse Reports — Campus Lost & Found')
@section('description', 'Search and browse lost and found items on campus')

@section('content')
<div class="space-y-6">
    {{-- Top Title & Quick Type Tabs --}}
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 border-b border-sand-300 pb-4">
        <div>
            <h1 class="font-heading text-2xl sm:text-3xl font-extrabold text-navy-900">Browse Lost &amp; Found Items</h1>
            <p class="text-sm text-slate-600 mt-0.5">{{ number_format($reports->total()) }} {{ Str::plural('item', $reports->total()) }} listed in the campus directory</p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            {{-- Quick Type Switcher --}}
            <div class="inline-flex rounded-lg bg-white border border-sand-300 p-1">
                <a href="{{ route('reports.index', array_filter(array_merge($filters, ['type' => null]))) }}"
                   class="px-3 py-1.5 rounded-md text-xs font-bold transition-colors {{ empty($filters['type']) ? 'bg-navy-800 text-white' : 'text-slate-600 hover:text-navy-900' }}">
                    All
                </a>
                <a href="{{ route('reports.index', array_merge($filters, ['type' => 'found'])) }}"
                   class="px-3 py-1.5 rounded-md text-xs font-bold transition-colors {{ ($filters['type'] ?? '') === 'found' ? 'bg-emerald-700 text-white' : 'text-slate-600 hover:text-navy-900' }}">
                    Found
                </a>
                <a href="{{ route('reports.index', array_merge($filters, ['type' => 'lost'])) }}"
                   class="px-3 py-1.5 rounded-md text-xs font-bold transition-colors {{ ($filters['type'] ?? '') === 'lost' ? 'bg-red-700 text-white' : 'text-slate-600 hover:text-navy-900' }}">
                    Lost
                </a>
            </div>

            {{-- Sort Selector (Connected to ReportController::index 'sort' filter) --}}
            <form method="GET" action="{{ route('reports.index') }}" class="inline-flex items-center">
                @foreach(collect($filters)->except('sort') as $key => $val)
                    @if(!empty($val))
                        <input type="hidden" name="{{ $key }}" value="{{ $val }}">
                    @endif
                @endforeach
                <label for="sort_select" class="sr-only">Sort by</label>
                <select name="sort" id="sort_select" onchange="this.form.submit()"
                        class="rounded-lg bg-white border border-sand-300 px-3 py-2 text-xs font-bold text-navy-900 focus:outline-none focus:border-navy-800 cursor-pointer">
                    <option value="newest" {{ ($filters['sort'] ?? 'newest') === 'newest' ? 'selected' : '' }}>Sort: Newest</option>
                    <option value="oldest" {{ ($filters['sort'] ?? '') === 'oldest' ? 'selected' : '' }}>Sort: Oldest</option>
                    <option value="title" {{ ($filters['sort'] ?? '') === 'title' ? 'selected' : '' }}>Sort: Title A–Z</option>
                </select>
            </form>

            @auth
                <a href="{{ route('reports.create') }}" class="btn-signal !py-2 !px-4 !text-xs">+ Report Item</a>
            @else
                <a href="{{ route('anonymous.create') }}" class="btn-signal !py-2 !px-4 !text-xs">+ Anonymous Report</a>
            @endauth
        </div>
    </div>

    {{-- Real-World Left Filter Sidebar + Right Item Grid --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        {{-- Sticky Filter Sidebar --}}
        <aside class="lg:col-span-3 lg:sticky lg:top-20">
            <div class="lf-card overflow-hidden">
                <div class="px-4 py-3 bg-sand-100 border-b border-sand-300 flex items-center justify-between">
                    <h2 class="font-heading font-bold text-sm text-navy-900">Filter Results</h2>
                    <a href="{{ route('reports.index') }}" class="text-xs font-bold text-signal-600 hover:underline">Reset</a>
                </div>

                <form method="GET" action="{{ route('reports.index') }}" class="p-4 space-y-4">
                    @if(!empty($filters['sort']))
                        <input type="hidden" name="sort" value="{{ $filters['sort'] }}">
                    @endif
                    <div>
                        <label for="keyword" class="block text-xs font-bold text-navy-900 mb-1">Keyword</label>
                        <input type="text" name="keyword" id="keyword" value="{{ $filters['keyword'] ?? '' }}" placeholder="Search title or details..."
                               class="lf-input !py-2">
                    </div>

                    <div>
                        <label for="type" class="block text-xs font-bold text-navy-900 mb-1">Report Type</label>
                        <select name="type" id="type" class="lf-input !py-2">
                            <option value="">All Types</option>
                            <option value="lost" {{ ($filters['type'] ?? '') === 'lost' ? 'selected' : '' }}>Lost</option>
                            <option value="found" {{ ($filters['type'] ?? '') === 'found' ? 'selected' : '' }}>Found</option>
                        </select>
                    </div>

                    <div>
                        <label for="category" class="block text-xs font-bold text-navy-900 mb-1">Category</label>
                        <select name="category" id="category" class="lf-input !py-2">
                            <option value="">All Categories</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat }}" {{ ($filters['category'] ?? '') === $cat ? 'selected' : '' }}>{{ ucfirst(str_replace('_', ' ', $cat)) }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="status" class="block text-xs font-bold text-navy-900 mb-1">Status</label>
                        <select name="status" id="status" class="lf-input !py-2">
                            <option value="">All Statuses</option>
                            @foreach(\App\Models\Report::STATUSES as $status)
                                <option value="{{ $status }}" {{ ($filters['status'] ?? '') === $status ? 'selected' : '' }}>{{ ucfirst($status) }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="location" class="block text-xs font-bold text-navy-900 mb-1">Location</label>
                        <input type="text" name="location" id="location" value="{{ $filters['location'] ?? '' }}" placeholder="e.g. Library"
                               class="lf-input !py-2">
                    </div>

                    <div class="grid grid-cols-2 lg:grid-cols-1 gap-3">
                        <div>
                            <label for="date_from" class="block text-xs font-bold text-navy-900 mb-1">Date From</label>
                            <input type="date" name="date_from" id="date_from" value="{{ $filters['date_from'] ?? '' }}"
                                   class="lf-input !py-2 text-xs">
                        </div>
                        <div>
                            <label for="date_to" class="block text-xs font-bold text-navy-900 mb-1">Date To</label>
                            <input type="date" name="date_to" id="date_to" value="{{ $filters['date_to'] ?? '' }}"
                                   class="lf-input !py-2 text-xs">
                        </div>
                    </div>

                    <button type="submit" class="btn-navy w-full !py-2.5 !text-xs">
                        Apply Filters
                    </button>
                </form>
            </div>
        </aside>

        {{-- Results Area --}}
        <div class="lg:col-span-9">
            @if($reports->isEmpty())
                <div class="lf-card p-12 text-center">
                    <h3 class="font-heading text-lg font-bold text-navy-900">No matching items found</h3>
                    <p class="text-sm text-slate-600 mt-1">Try broadening your filters or clearing the search term.</p>
                    <a href="{{ route('reports.index') }}" class="btn-outline !mt-4 !py-2 !px-4 !text-xs">Clear all filters</a>
                </div>
            @else
                <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-5">
                    @foreach($reports as $report)
                        <a href="{{ route('reports.show', $report) }}"
                           class="lf-card overflow-hidden hover:border-navy-700 transition-colors flex flex-col group">
                            <div class="relative h-44 bg-sand-100 border-b border-sand-200 overflow-hidden">
                                @if($report->image_path)
                                    <img src="{{ Storage::url($report->image_path) }}" alt="{{ $report->title }}"
                                         class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                                @else
                                    <div class="w-full h-full flex flex-col items-center justify-center {{ $report->type === 'lost' ? 'bg-red-50/70 text-red-700/50' : 'bg-emerald-50/70 text-emerald-700/60' }}">
                                        <svg class="w-9 h-9 mb-1" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5zm10.5-11.25h.008v.008h-.008V8.25zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z"/>
                                        </svg>
                                        <span class="text-[11px] font-semibold">No photo attached</span>
                                    </div>
                                @endif

                                <div class="absolute top-2.5 left-2.5 flex items-center gap-1.5">
                                    <span class="px-2.5 py-0.5 rounded text-[11px] font-bold uppercase tracking-wide text-white {{ $report->type === 'lost' ? 'bg-red-700' : 'bg-emerald-700' }}">
                                        {{ $report->type }}
                                    </span>
                                    @if($report->is_anonymous)
                                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-navy-900/90 text-white">
                                            Anonymous
                                        </span>
                                    @endif
                                </div>

                                <span class="absolute top-2.5 right-2.5 px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-white/95 text-navy-900 border border-sand-300">
                                    {{ $report->status }}
                                </span>
                            </div>

                            <div class="p-4 flex-1 flex flex-col justify-between">
                                <div>
                                    <span class="text-[11px] font-bold uppercase tracking-wide text-slate-500">
                                        {{ ucfirst(str_replace('_', ' ', $report->category)) }}
                                    </span>
                                    <h3 class="font-heading font-bold text-base text-navy-900 group-hover:text-signal-600 transition-colors leading-snug mt-0.5 mb-1">
                                        {{ Str::limit($report->title, 50) }}
                                    </h3>
                                    <p class="text-xs text-slate-600 leading-relaxed line-clamp-2">
                                        {{ Str::limit($report->description, 100) }}
                                    </p>
                                </div>

                                <div class="mt-4 pt-3 border-t border-sand-200 space-y-1.5">
                                    <div class="flex items-center justify-between text-xs font-semibold text-slate-600">
                                        <span class="inline-flex items-center gap-1 truncate pr-2">
                                            <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z"/></svg>
                                            <span class="truncate">{{ Str::limit($report->location, 22) }}</span>
                                        </span>
                                        <span class="font-mono text-[11px] text-slate-500 shrink-0">{{ $report->date_occurred->format('M d, Y') }}</span>
                                    </div>
                                    <p class="text-[11px] text-slate-500">
                                        By <span class="font-semibold text-navy-900">{{ $report->is_anonymous ? 'Anonymous' : ($report->user->name ?? 'Unknown') }}</span>
                                    </p>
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
    </div>
</div>
@endsection
