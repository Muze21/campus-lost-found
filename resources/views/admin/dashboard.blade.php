@extends('layouts.app')
@section('title', 'Staff Dashboard — Lost & Found Desk')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 border-b border-sand-300 pb-4">
        <div>
            <h1 class="font-heading text-2xl sm:text-3xl font-extrabold text-navy-900">Lost &amp; Found Staff Console</h1>
            <p class="text-sm text-slate-600 mt-0.5">Private inventory, automated Lost ↔ Found matches, and reporter contacts.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('reports.create') }}" class="btn-signal !py-2 !px-4 !text-xs">+ Log Walk-in Item</a>
            <a href="{{ route('admin.reports') }}" class="btn-navy !py-2 !px-4 !text-xs">All Reports →</a>
            <a href="{{ route('admin.audit-logs') }}" class="btn-outline !py-2 !px-4 !text-xs">Audit Logs</a>
        </div>
    </div>

    {{-- Stats Strip --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4">
        @foreach([
            ['Total Reports', $stats['total_reports'], 'text-navy-900'],
            ['Active Lost', $stats['open_lost'], 'text-red-700'],
            ['Active Found', $stats['open_found'], 'text-emerald-700'],
            ['Items Reunited', $stats['reunited'], 'text-signal-600'],
            ['Strong Matches', $stats['pending_matches'], 'text-amber-700'],
        ] as [$label, $value, $color])
            <div class="lf-card p-4">
                <p class="text-xs font-bold text-slate-500">{{ $label }}</p>
                <p class="font-heading text-3xl font-extrabold {{ $color }} mt-1 tabular-nums">{{ number_format($value) }}</p>
            </div>
        @endforeach
    </div>

    {{-- Top Automated Matches (Staff Priority Queue) --}}
    <section class="lf-card overflow-hidden">
        <div class="px-5 py-3.5 bg-navy-800 text-white flex items-center justify-between">
            <h2 class="font-heading font-bold text-sm text-white">Top Automated Lost ↔ Found Matches</h2>
            <span class="font-mono text-[11px] text-slate-300">5-Signal Engine</span>
        </div>
        <div class="divide-y divide-sand-200">
            @forelse($topMatches as $match)
                <div class="px-5 py-4 flex flex-col md:flex-row md:items-center justify-between gap-4 hover:bg-sand-50">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 flex-1">
                        <div class="p-3 rounded-lg bg-red-50/70 border border-red-200">
                            <div class="flex items-center justify-between gap-2 mb-1">
                                <span class="text-[10px] font-bold uppercase text-red-800">Lost #{{ $match->lostReport->id }}</span>
                                @if($match->lostReport->contact_phone)
                                    <span class="font-mono text-[11px] font-bold text-navy-900">{{ $match->lostReport->contact_phone }}</span>
                                @endif
                            </div>
                            <a href="{{ route('reports.show', $match->lostReport) }}" class="text-sm font-bold text-navy-900 hover:text-signal-600 block truncate">
                                {{ $match->lostReport->title }}
                            </a>
                            <p class="text-[11px] text-slate-600 truncate mt-0.5">{{ $match->lostReport->location }} · {{ $match->lostReport->date_occurred->format('M d') }}</p>
                        </div>

                        <div class="p-3 rounded-lg bg-emerald-50/70 border border-emerald-200">
                            <div class="flex items-center justify-between gap-2 mb-1">
                                <span class="text-[10px] font-bold uppercase text-emerald-800">Found #{{ $match->foundReport->id }}</span>
                                @if($match->foundReport->contact_phone)
                                    <span class="font-mono text-[11px] font-bold text-navy-900">{{ $match->foundReport->contact_phone }}</span>
                                @endif
                            </div>
                            <a href="{{ route('reports.show', $match->foundReport) }}" class="text-sm font-bold text-navy-900 hover:text-signal-600 block truncate">
                                {{ $match->foundReport->title }}
                            </a>
                            <p class="text-[11px] text-slate-600 truncate mt-0.5">{{ $match->foundReport->location }} · {{ $match->foundReport->date_occurred->format('M d') }}</p>
                        </div>
                    </div>

                    <div class="flex md:flex-col items-center md:items-end justify-between gap-2 shrink-0">
                        <span class="px-2.5 py-1 rounded font-mono text-xs font-bold tabular-nums {{ $match->score >= 75 ? 'bg-emerald-700 text-white' : ($match->score >= 50 ? 'bg-amber-200 text-amber-950' : 'bg-sand-200 text-slate-700') }}">
                            {{ $match->score }}% match
                        </span>
                        <a href="{{ route('reports.show', $match->lostReport) }}" class="text-xs font-bold text-signal-600 hover:underline">
                            Review Pair →
                        </a>
                    </div>
                </div>
            @empty
                <div class="p-8 text-center text-sm text-slate-500">
                    No active Lost ↔ Found matches yet. Matches appear automatically as reports come in.
                </div>
            @endforelse
        </div>
    </section>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Recent Reports --}}
        <section class="lf-card overflow-hidden">
            <div class="px-5 py-3.5 bg-sand-100 border-b border-sand-300 flex items-center justify-between">
                <h2 class="font-heading font-bold text-sm text-navy-900">Recent Incoming Reports</h2>
                <a href="{{ route('admin.reports') }}" class="text-xs font-bold text-signal-600 hover:underline">View all →</a>
            </div>
            <div class="divide-y divide-sand-200">
                @forelse($recentReports as $report)
                    <div class="px-5 py-3 flex items-center justify-between gap-4 hover:bg-sand-50">
                        <div class="min-w-0">
                            <a href="{{ route('reports.show', $report) }}" class="text-sm font-bold text-navy-900 hover:text-signal-600 block truncate">
                                {{ Str::limit($report->title, 40) }}
                            </a>
                            <p class="text-xs text-slate-500 mt-0.5 flex flex-wrap items-center gap-x-2">
                                <span>{{ $report->location }}</span>
                                @if($report->contact_phone)
                                    <span class="font-mono font-semibold text-navy-800">· {{ $report->contact_phone }}</span>
                                @endif
                            </p>
                        </div>
                        <div class="flex items-center gap-1.5 shrink-0">
                            <span class="text-[11px] font-bold px-2 py-0.5 rounded uppercase {{ $report->type === 'lost' ? 'bg-red-100 text-red-800' : 'bg-emerald-100 text-emerald-800' }}">
                                {{ $report->type }}
                            </span>
                            <span class="text-[11px] font-bold px-2 py-0.5 rounded bg-sand-200 text-slate-700">
                                {{ ucfirst($report->status) }}
                            </span>
                        </div>
                    </div>
                @empty
                    <div class="p-6 text-center text-sm text-slate-500">No reports yet.</div>
                @endforelse
            </div>
        </section>

        {{-- Recent Activity --}}
        <section class="lf-card overflow-hidden">
            <div class="px-5 py-3.5 bg-sand-100 border-b border-sand-300 flex items-center justify-between">
                <h2 class="font-heading font-bold text-sm text-navy-900">Recent Activity</h2>
                <a href="{{ route('admin.audit-logs') }}" class="text-xs font-bold text-signal-600 hover:underline">Full Log →</a>
            </div>
            <div class="divide-y divide-sand-200">
                @forelse($recentAuditLogs as $log)
                    <div class="px-5 py-3 hover:bg-sand-50">
                        <p class="text-sm text-navy-900">
                            <span class="font-bold">{{ $log->user->name ?? 'Public Reporter' }}</span>
                            <span class="text-slate-600">{{ str_replace('.', ' ', $log->action) }}</span>
                        </p>
                        <p class="text-xs text-slate-500 mt-0.5">{{ $log->created_at->diffForHumans() }}</p>
                    </div>
                @empty
                    <div class="p-6 text-center text-sm text-slate-500">No activity yet.</div>
                @endforelse
            </div>
        </section>
    </div>
</div>
@endsection
