@extends('layouts.app')
@section('title', 'All Reports — Staff Console')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 border-b border-sand-300 pb-4">
        <div>
            <h1 class="font-heading text-2xl sm:text-3xl font-extrabold text-navy-900">Lost &amp; Found Inventory</h1>
            <p class="text-sm text-slate-600 mt-0.5">{{ number_format($reports->total()) }} total records · Staff-only access including reporter phone numbers.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            {{-- Quick Type Tabs --}}
            <div class="inline-flex rounded-lg bg-white border border-sand-300 p-1">
                <a href="{{ route('admin.reports', array_filter(array_merge($filters, ['type' => null]))) }}"
                   class="px-3 py-1.5 rounded-md text-xs font-bold {{ empty($filters['type']) ? 'bg-navy-800 text-white' : 'text-slate-600 hover:text-navy-900' }}">
                    All
                </a>
                <a href="{{ route('admin.reports', array_merge($filters, ['type' => 'lost'])) }}"
                   class="px-3 py-1.5 rounded-md text-xs font-bold {{ ($filters['type'] ?? '') === 'lost' ? 'bg-red-700 text-white' : 'text-slate-600 hover:text-navy-900' }}">
                    Lost
                </a>
                <a href="{{ route('admin.reports', array_merge($filters, ['type' => 'found'])) }}"
                   class="px-3 py-1.5 rounded-md text-xs font-bold {{ ($filters['type'] ?? '') === 'found' ? 'bg-emerald-700 text-white' : 'text-slate-600 hover:text-navy-900' }}">
                    Found
                </a>
            </div>

            <a href="{{ route('reports.create') }}" class="btn-signal !py-2 !px-4 !text-xs">+ Log Walk-in Item</a>
        </div>
    </div>

    {{-- Filter Bar --}}
    <form method="GET" action="{{ route('admin.reports') }}" class="lf-card p-4 space-y-3">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            <div class="lg:col-span-2">
                <label class="block text-xs font-bold text-navy-900 mb-1">Keyword</label>
                <input type="text" name="keyword" value="{{ $filters['keyword'] ?? '' }}" placeholder="Search title, description, or location..." class="lf-input !py-2">
            </div>
            <div>
                <label class="block text-xs font-bold text-navy-900 mb-1">Category</label>
                <select name="category" class="lf-input !py-2">
                    <option value="">All Categories</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat }}" {{ ($filters['category'] ?? '') === $cat ? 'selected' : '' }}>{{ ucfirst(str_replace('_', ' ', $cat)) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-navy-900 mb-1">Status</label>
                <select name="status" class="lf-input !py-2">
                    <option value="">All Statuses</option>
                    @foreach(\App\Models\Report::STATUSES as $s)
                        <option value="{{ $s }}" {{ ($filters['status'] ?? '') === $s ? 'selected' : '' }}>{{ ucfirst($s) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-navy-900 mb-1">Sort By</label>
                <select name="sort" class="lf-input !py-2">
                    <option value="newest" {{ ($filters['sort'] ?? 'newest') === 'newest' ? 'selected' : '' }}>Newest First</option>
                    <option value="oldest" {{ ($filters['sort'] ?? '') === 'oldest' ? 'selected' : '' }}>Oldest First</option>
                    <option value="title" {{ ($filters['sort'] ?? '') === 'title' ? 'selected' : '' }}>Title A–Z</option>
                </select>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
            <div>
                <label class="block text-xs font-bold text-navy-900 mb-1">Location</label>
                <input type="text" name="location" value="{{ $filters['location'] ?? '' }}" placeholder="e.g. Library" class="lf-input !py-2">
            </div>
            <div>
                <label class="block text-xs font-bold text-navy-900 mb-1">Date From</label>
                <input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}" class="lf-input !py-2 text-xs">
            </div>
            <div>
                <label class="block text-xs font-bold text-navy-900 mb-1">Date To</label>
                <input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}" class="lf-input !py-2 text-xs">
            </div>
            <div class="flex items-center gap-2">
                @if(!empty($filters['type']))
                    <input type="hidden" name="type" value="{{ $filters['type'] }}">
                @endif
                <button type="submit" class="btn-navy !py-2 !px-5 !text-xs flex-1">Apply Filter</button>
                <a href="{{ route('admin.reports') }}" class="btn-outline !py-2 !px-3.5 !text-xs">Reset</a>
            </div>
        </div>
    </form>

    {{-- Inventory Table (No Images — Focused on Item Data & Private Contact Numbers) --}}
    <div class="lf-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-navy-800 text-white">
                    <tr>
                        <th class="text-left px-4 py-3 text-xs font-bold uppercase tracking-wider">ID</th>
                        <th class="text-left px-4 py-3 text-xs font-bold uppercase tracking-wider">Item</th>
                        <th class="text-left px-4 py-3 text-xs font-bold uppercase tracking-wider">Type</th>
                        <th class="text-left px-4 py-3 text-xs font-bold uppercase tracking-wider">Location</th>
                        <th class="text-left px-4 py-3 text-xs font-bold uppercase tracking-wider">Contact Phone</th>
                        <th class="text-left px-4 py-3 text-xs font-bold uppercase tracking-wider">Status</th>
                        <th class="text-left px-4 py-3 text-xs font-bold uppercase tracking-wider">Date</th>
                        <th class="text-right px-4 py-3 text-xs font-bold uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-sand-200">
                    @forelse($reports as $report)
                        <tr class="hover:bg-sand-50">
                            <td class="px-4 py-3 font-mono text-xs text-slate-500">#{{ $report->id }}</td>
                            <td class="px-4 py-3">
                                <a href="{{ route('reports.show', $report) }}" class="font-bold text-navy-900 hover:text-signal-600 block">
                                    {{ Str::limit($report->title, 36) }}
                                </a>
                                <span class="text-[11px] font-semibold text-slate-500">{{ ucfirst(str_replace('_', ' ', $report->category)) }}</span>
                            </td>
                            <td class="px-4 py-3">
                                <span class="text-xs font-bold px-2 py-0.5 rounded uppercase {{ $report->type === 'lost' ? 'bg-red-100 text-red-800' : 'bg-emerald-100 text-emerald-800' }}">
                                    {{ $report->type }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-xs font-medium text-slate-700">{{ Str::limit($report->location, 24) }}</td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                @if($report->contact_phone)
                                    <a href="tel:{{ preg_replace('/[^0-9+]/', '', $report->contact_phone) }}" class="font-mono text-xs font-bold text-navy-900 hover:text-signal-600">
                                        {{ $report->contact_phone }}
                                    </a>
                                @else
                                    <span class="text-xs text-slate-400">—</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <span class="text-xs font-bold px-2 py-0.5 rounded
                                    {{ $report->status === 'open' ? 'bg-sky-100 text-sky-900' : '' }}
                                    {{ $report->status === 'claimed' ? 'bg-amber-100 text-amber-900' : '' }}
                                    {{ $report->status === 'resolved' ? 'bg-emerald-100 text-emerald-900' : '' }}
                                    {{ $report->status === 'closed' ? 'bg-sand-200 text-slate-700' : '' }}
                                ">{{ ucfirst($report->status) }}</span>
                            </td>
                            <td class="px-4 py-3 font-mono text-xs text-slate-600 whitespace-nowrap">{{ $report->date_occurred->format('M d, Y') }}</td>
                            <td class="px-4 py-3 text-right whitespace-nowrap space-x-2.5">
                                <a href="{{ route('reports.show', $report) }}" class="text-xs font-bold text-navy-800 hover:text-signal-600">View</a>
                                @if($report->canTransitionTo(\App\Models\Report::STATUS_RESOLVED))
                                    <form method="POST" action="{{ route('reports.resolve', $report) }}" class="inline"
                                          onsubmit="return confirmFormSubmit(event, 'Mark Returned?', 'Mark report #{{ $report->id }} as returned to owner?', 'Mark Returned')">
                                        @csrf
                                        <button type="submit" class="text-xs font-bold text-emerald-700 hover:underline">Resolve</button>
                                    </form>
                                @endif
                                @if($report->status !== 'closed')
                                    <form method="POST" action="{{ route('admin.reports.moderate', $report) }}" class="inline"
                                          onsubmit="return confirmFormSubmit(event, 'Close Report #{{ $report->id }}?', 'This report will be closed and removed from active matching.', 'Close Report')">
                                        @csrf
                                        <input type="hidden" name="action" value="close">
                                        <input type="hidden" name="reason" value="Admin moderation">
                                        <button type="submit" class="text-xs font-bold text-red-700 hover:underline">Close</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-4 py-10 text-center text-slate-500">No reports match your filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div>
        {{ $reports->links() }}
    </div>
</div>
@endsection
