@extends('layouts.app')
@section('title', 'Campus Lost & Found — Reuniting Lost Items on Campus')
@section('description', 'Official Campus Lost & Found platform. Easily report lost items, submit found items, and automatically match lost property.')

@section('hero')
{{-- Full-Bleed Heritage Navy Search Banner (Real Lost & Found Portal Pattern) --}}
<section class="bg-navy-800 text-white border-b-4 border-signal-500">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-16">
        <div class="text-center max-w-2xl mx-auto">
            <h1 class="font-heading text-3xl sm:text-5xl font-extrabold text-white leading-tight">
                Lost or found something on campus?
            </h1>
            <p class="mt-3 text-base text-slate-300 leading-relaxed">
                Search items reported across campus buildings, or log a lost or found item so we can automatically match it with its owner.
            </p>
        </div>

        {{-- Central Prominent Search Bar --}}
        <form method="GET" action="{{ route('reports.index') }}" class="mt-8 max-w-3xl mx-auto bg-white rounded-xl p-1.5 shadow-lg border border-navy-900/20">
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-1.5">
                <div class="flex-1 flex items-center px-3">
                    <svg class="w-5 h-5 text-slate-400 mr-2.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/>
                    </svg>
                    <input type="text" name="keyword" placeholder="What did you lose? e.g. AirPods, wallet, student ID, Library..."
                           class="w-full bg-transparent text-sm font-medium text-[#1A1E24] placeholder:text-slate-500 focus:outline-none py-2.5">
                </div>

                <div class="hidden sm:block w-px h-7 bg-sand-300"></div>

                <div class="sm:w-44 px-2">
                    <select name="category" class="w-full bg-transparent text-sm font-semibold text-navy-800 focus:outline-none py-2.5 cursor-pointer">
                        <option value="">All Categories</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat }}">{{ ucfirst(str_replace('_', ' ', $cat)) }}</option>
                        @endforeach
                    </select>
                </div>

                <button type="submit" class="btn-signal !py-3 !px-6 shrink-0">
                    Search Items
                </button>
            </div>
        </form>

        {{-- Real-World Dual Lost / Found Action Bar --}}
        <div class="mt-6 max-w-3xl mx-auto grid grid-cols-1 sm:grid-cols-2 gap-3.5">
            @auth
                <a href="{{ route('reports.create', ['type' => 'lost']) }}"
                   class="flex items-center justify-between gap-4 p-4 rounded-xl bg-navy-900/80 border border-navy-700 hover:border-signal-500 transition-colors group">
                    <div class="flex items-center gap-3.5">
                        <span class="w-10 h-10 rounded-lg bg-red-600 text-white flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                        </span>
                        <div>
                            <p class="font-heading font-bold text-sm text-white group-hover:text-signal-100">I Lost Something</p>
                            <p class="text-xs text-slate-300 mt-0.5">Post a lost report &amp; get match alerts</p>
                        </div>
                    </div>
                    <span class="text-slate-400 group-hover:text-white font-bold">→</span>
                </a>

                <a href="{{ route('reports.create', ['type' => 'found']) }}"
                   class="flex items-center justify-between gap-4 p-4 rounded-xl bg-navy-900/80 border border-navy-700 hover:border-emerald-400 transition-colors group">
                    <div class="flex items-center gap-3.5">
                        <span class="w-10 h-10 rounded-lg bg-emerald-600 text-white flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </span>
                        <div>
                            <p class="font-heading font-bold text-sm text-white group-hover:text-emerald-200">I Found Something</p>
                            <p class="text-xs text-slate-300 mt-0.5">Log a found item for its rightful owner</p>
                        </div>
                    </div>
                    <span class="text-slate-400 group-hover:text-white font-bold">→</span>
                </a>
            @else
                <a href="{{ route('register') }}"
                   class="flex items-center justify-between gap-4 p-4 rounded-xl bg-navy-900/80 border border-navy-700 hover:border-signal-500 transition-colors group">
                    <div class="flex items-center gap-3.5">
                        <span class="w-10 h-10 rounded-lg bg-signal-500 text-white flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z"/></svg>
                        </span>
                        <div>
                            <p class="font-heading font-bold text-sm text-white">Report with Campus Account</p>
                            <p class="text-xs text-slate-300 mt-0.5">Upload photos, track matches &amp; verify claims</p>
                        </div>
                    </div>
                    <span class="text-slate-400 group-hover:text-white font-bold">→</span>
                </a>

                <a href="{{ route('anonymous.create') }}"
                   class="flex items-center justify-between gap-4 p-4 rounded-xl bg-navy-900/80 border border-navy-700 hover:border-emerald-400 transition-colors group">
                    <div class="flex items-center gap-3.5">
                        <span class="w-10 h-10 rounded-lg bg-emerald-600 text-white flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                        </span>
                        <div>
                            <p class="font-heading font-bold text-sm text-white">Submit Anonymous Report</p>
                            <p class="text-xs text-slate-300 mt-0.5">Quickly log a lost or found item without signing in</p>
                        </div>
                    </div>
                    <span class="text-slate-400 group-hover:text-white font-bold">→</span>
                </a>
            @endauth
        </div>
    </div>
</section>

{{-- Clean Factual Registry Counter Strip --}}
<div class="bg-white border-b border-sand-300">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-2 lg:grid-cols-4 divide-x divide-sand-200">
            <div class="py-4 px-4 sm:px-6 flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-600">Total Reports</span>
                <span class="font-heading text-xl font-extrabold text-navy-800 tabular-nums">{{ number_format($stats['total_reports']) }}</span>
            </div>
            <div class="py-4 px-4 sm:px-6 flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-600 flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-red-600"></span> Active Lost
                </span>
                <span class="font-heading text-xl font-extrabold text-red-700 tabular-nums">{{ number_format($stats['open_lost']) }}</span>
            </div>
            <div class="py-4 px-4 sm:px-6 flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-600 flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-emerald-600"></span> Active Found
                </span>
                <span class="font-heading text-xl font-extrabold text-emerald-700 tabular-nums">{{ number_format($stats['open_found']) }}</span>
            </div>
            <div class="py-4 px-4 sm:px-6 flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-600">Items Reunited</span>
                <span class="font-heading text-xl font-extrabold text-signal-600 tabular-nums">{{ number_format($stats['reunited']) }}</span>
            </div>
        </div>
    </div>
</div>
@endsection

@section('content')
<div class="space-y-10">
    {{-- Quick Category Bar --}}
    @if(!empty($categories))
        <div class="flex flex-wrap items-center gap-2">
            <span class="text-xs font-bold text-slate-600 mr-1">Browse by category:</span>
            @foreach($categories as $cat)
                <a href="{{ route('reports.index', ['category' => $cat]) }}"
                   class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-white text-navy-800 border border-sand-300 hover:border-navy-800 hover:bg-navy-800 hover:text-white transition-colors">
                    {{ ucfirst(str_replace('_', ' ', $cat)) }}
                </a>
            @endforeach
        </div>
    @endif

    {{-- Recently Found Items --}}
    @if($recentFound->isNotEmpty())
        <section class="space-y-4">
            <div class="flex items-end justify-between gap-4 border-b border-sand-300 pb-3">
                <div>
                    <h2 class="font-heading text-2xl font-extrabold text-navy-900">Recently Found Items</h2>
                    <p class="text-sm text-slate-600 mt-0.5">Items turned in around campus waiting for their owner</p>
                </div>
                <a href="{{ route('reports.index', ['type' => 'found']) }}" class="text-sm font-bold text-signal-600 hover:text-signal-700 shrink-0">
                    View all found →
                </a>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                @foreach($recentFound as $report)
                    <a href="{{ route('reports.show', $report) }}"
                       class="lf-card overflow-hidden hover:border-navy-700 transition-colors flex flex-col group">
                        <div class="relative h-40 bg-sand-100 border-b border-sand-200 overflow-hidden">
                            @if($report->image_path)
                                <img src="{{ Storage::url($report->image_path) }}" alt="{{ $report->title }}"
                                     class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                            @else
                                <div class="w-full h-full bg-emerald-50/70 flex flex-col items-center justify-center text-emerald-700/60">
                                    <svg class="w-9 h-9 mb-1" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5zm10.5-11.25h.008v.008h-.008V8.25zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z"/>
                                    </svg>
                                    <span class="text-[11px] font-semibold">No photo attached</span>
                                </div>
                            @endif
                            <span class="absolute top-2.5 left-2.5 px-2.5 py-0.5 rounded text-[11px] font-bold uppercase tracking-wide bg-emerald-700 text-white">
                                Found
                            </span>
                        </div>

                        <div class="p-4 flex-1 flex flex-col justify-between">
                            <div>
                                <span class="text-[11px] font-bold uppercase tracking-wide text-slate-500">
                                    {{ ucfirst(str_replace('_', ' ', $report->category)) }}
                                </span>
                                <h3 class="font-heading font-bold text-[15px] text-navy-900 group-hover:text-signal-600 transition-colors line-clamp-1 mt-0.5">
                                    {{ $report->title }}
                                </h3>
                                <p class="text-xs text-slate-600 mt-1 line-clamp-2 leading-relaxed">
                                    {{ $report->description }}
                                </p>
                            </div>
                            <div class="mt-3.5 pt-2.5 border-t border-sand-200 flex items-center justify-between text-[11px] font-semibold text-slate-500">
                                <span class="inline-flex items-center gap-1 truncate pr-2">
                                    <svg class="w-3.5 h-3.5 shrink-0 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z"/></svg>
                                    <span class="truncate">{{ Str::limit($report->location, 18) }}</span>
                                </span>
                                <span class="font-mono shrink-0">{{ $report->date_occurred->format('M d') }}</span>
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Recently Reported Lost --}}
    @if($recentLost->isNotEmpty())
        <section class="space-y-4">
            <div class="flex items-end justify-between gap-4 border-b border-sand-300 pb-3">
                <div>
                    <h2 class="font-heading text-2xl font-extrabold text-navy-900">Recently Reported Lost</h2>
                    <p class="text-sm text-slate-600 mt-0.5">Items reported missing by students and staff</p>
                </div>
                <a href="{{ route('reports.index', ['type' => 'lost']) }}" class="text-sm font-bold text-signal-600 hover:text-signal-700 shrink-0">
                    View all lost →
                </a>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                @foreach($recentLost as $report)
                    <a href="{{ route('reports.show', $report) }}"
                       class="lf-card overflow-hidden hover:border-navy-700 transition-colors flex flex-col group">
                        <div class="relative h-40 bg-sand-100 border-b border-sand-200 overflow-hidden">
                            @if($report->image_path)
                                <img src="{{ Storage::url($report->image_path) }}" alt="{{ $report->title }}"
                                     class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                            @else
                                <div class="w-full h-full bg-red-50/70 flex flex-col items-center justify-center text-red-700/50">
                                    <svg class="w-9 h-9 mb-1" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5zm10.5-11.25h.008v.008h-.008V8.25zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z"/>
                                    </svg>
                                    <span class="text-[11px] font-semibold">No photo attached</span>
                                </div>
                            @endif
                            <span class="absolute top-2.5 left-2.5 px-2.5 py-0.5 rounded text-[11px] font-bold uppercase tracking-wide bg-red-700 text-white">
                                Lost
                            </span>
                        </div>

                        <div class="p-4 flex-1 flex flex-col justify-between">
                            <div>
                                <span class="text-[11px] font-bold uppercase tracking-wide text-slate-500">
                                    {{ ucfirst(str_replace('_', ' ', $report->category)) }}
                                </span>
                                <h3 class="font-heading font-bold text-[15px] text-navy-900 group-hover:text-signal-600 transition-colors line-clamp-1 mt-0.5">
                                    {{ $report->title }}
                                </h3>
                                <p class="text-xs text-slate-600 mt-1 line-clamp-2 leading-relaxed">
                                    {{ $report->description }}
                                </p>
                            </div>
                            <div class="mt-3.5 pt-2.5 border-t border-sand-200 flex items-center justify-between text-[11px] font-semibold text-slate-500">
                                <span class="inline-flex items-center gap-1 truncate pr-2">
                                    <svg class="w-3.5 h-3.5 shrink-0 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z"/></svg>
                                    <span class="truncate">{{ Str::limit($report->location, 18) }}</span>
                                </span>
                                <span class="font-mono shrink-0">{{ $report->date_occurred->format('M d') }}</span>
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- How It Works --}}
    <section class="lf-card p-6 sm:p-8">
        <h2 class="font-heading text-xl font-extrabold text-navy-900 mb-6">How Campus Lost &amp; Found Works</h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="flex items-start gap-4">
                <span class="w-8 h-8 rounded-lg bg-navy-800 text-white font-mono text-sm font-bold flex items-center justify-center shrink-0">1</span>
                <div>
                    <h3 class="font-heading font-bold text-sm text-navy-900">Report Your Item</h3>
                    <p class="text-xs text-slate-600 mt-1 leading-relaxed">Post what you lost or found with building location, date, description, and an optional photo.</p>
                </div>
            </div>
            <div class="flex items-start gap-4">
                <span class="w-8 h-8 rounded-lg bg-signal-500 text-white font-mono text-sm font-bold flex items-center justify-center shrink-0">2</span>
                <div>
                    <h3 class="font-heading font-bold text-sm text-navy-900">Automated Matching</h3>
                    <p class="text-xs text-slate-600 mt-1 leading-relaxed">Our 5-signal matcher compares category, location, date proximity, and text to flag likely pairs.</p>
                </div>
            </div>
            <div class="flex items-start gap-4">
                <span class="w-8 h-8 rounded-lg bg-emerald-700 text-white font-mono text-sm font-bold flex items-center justify-center shrink-0">3</span>
                <div>
                    <h3 class="font-heading font-bold text-sm text-navy-900">Verify &amp; Hand Over</h3>
                    <p class="text-xs text-slate-600 mt-1 leading-relaxed">Owners submit identifying proof to claim found items so belongings return to the right hands.</p>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection
