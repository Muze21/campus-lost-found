@extends('layouts.app')
@section('title', $report->title . ' — Staff Case Detail')

@section('content')
@php
    $cleanPhone = $report->contact_phone ? preg_replace('/[^0-9+]/', '', $report->contact_phone) : null;
    $waPhone = $cleanPhone ? preg_replace('/^0/', '62', ltrim($cleanPhone, '+')) : null;
@endphp

<div class="space-y-6">
    {{-- Breadcrumb --}}
    <div class="flex items-center justify-between">
        <a href="{{ route('admin.reports') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-navy-800 hover:text-signal-600">
            ← Back to All Reports
        </a>
        <span class="font-mono text-xs font-semibold text-slate-500">Case #{{ $report->id }}</span>
    </div>

    {{-- 2-Column Staff Case Layout (Zero Images — Pure Actionable Data & Matches) --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        {{-- Left Column: Description, Map Pin, Potential Matches --}}
        <div class="lg:col-span-7 space-y-6">
            <div class="lf-card p-6 space-y-5">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded text-xs font-bold uppercase tracking-wide text-white {{ $report->type === 'lost' ? 'bg-red-700' : 'bg-emerald-700' }}">
                        {{ $report->type }}
                    </span>
                    <span class="px-2.5 py-0.5 rounded text-xs font-bold uppercase
                        {{ $report->status === 'open' ? 'bg-sky-100 text-sky-900' : '' }}
                        {{ $report->status === 'claimed' ? 'bg-amber-100 text-amber-900' : '' }}
                        {{ $report->status === 'resolved' ? 'bg-emerald-100 text-emerald-900' : '' }}
                        {{ $report->status === 'closed' ? 'bg-sand-200 text-slate-700' : '' }}
                    ">{{ $report->status }}</span>
                    @if($report->is_anonymous)
                        <span class="px-2.5 py-0.5 rounded text-xs font-bold bg-navy-800 text-white">Public Submission</span>
                    @else
                        <span class="px-2.5 py-0.5 rounded text-xs font-bold bg-sand-200 text-navy-900">Staff Logged</span>
                    @endif
                </div>

                <h1 class="font-heading text-2xl sm:text-3xl font-extrabold text-navy-900 leading-tight">{{ $report->title }}</h1>

                <div class="pt-4 border-t border-sand-200">
                    <h2 class="font-heading text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">Item Description</h2>
                    <div class="text-[15px] text-[#1A1E24] leading-relaxed whitespace-pre-line">
                        {{ $report->description }}
                    </div>
                </div>
            </div>

            {{-- Potential Matches (With Matched Reporter Contact Phone for Staff!) --}}
            <section class="lf-card overflow-hidden">
                <div class="px-6 py-4 bg-navy-800 text-white flex items-center justify-between">
                    <h2 class="font-heading font-bold text-sm text-white">Potential Matches ({{ $matches->count() }})</h2>
                    <span class="font-mono text-[11px] text-slate-300">5-Signal Score</span>
                </div>

                <div class="p-6 space-y-4">
                    @forelse($matches as $match)
                        @php
                            $otherReport = $report->type === 'lost' ? $match->foundReport : $match->lostReport;
                        @endphp
                        <div class="p-4 rounded-lg border border-sand-300 bg-sand-50">
                            <div class="flex items-start justify-between gap-4 mb-3">
                                <div>
                                    <div class="flex items-center gap-2 mb-1">
                                        <span class="text-[10px] font-bold uppercase px-2 py-0.5 rounded text-white {{ $otherReport->type === 'lost' ? 'bg-red-700' : 'bg-emerald-700' }}">
                                            {{ $otherReport->type }} #{{ $otherReport->id }}
                                        </span>
                                        @if($otherReport->contact_phone)
                                            <span class="font-mono text-xs font-bold text-navy-900">Tel: {{ $otherReport->contact_phone }}</span>
                                        @endif
                                    </div>
                                    <a href="{{ route('reports.show', $otherReport) }}" class="font-heading font-bold text-base text-navy-900 hover:text-signal-600">
                                        {{ $otherReport->title }}
                                    </a>
                                    <p class="text-xs text-slate-600 mt-0.5">
                                        {{ $otherReport->location }} · {{ $otherReport->date_occurred->format('M d, Y') }}
                                    </p>
                                </div>
                                <span class="shrink-0 px-2.5 py-1 rounded font-mono text-xs font-bold tabular-nums
                                    {{ $match->score >= 75 ? 'bg-emerald-700 text-white' : '' }}
                                    {{ $match->score >= 50 && $match->score < 75 ? 'bg-amber-200 text-amber-950' : '' }}
                                    {{ $match->score < 50 ? 'bg-sand-200 text-slate-700' : '' }}
                                ">{{ $match->score }}/100</span>
                            </div>

                            <div class="space-y-2 pt-3 border-t border-sand-200">
                                @foreach($match->explanation ?? [] as $signal)
                                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-1.5 items-center text-xs">
                                        <div class="sm:col-span-4 font-bold text-slate-700 capitalize">
                                            {{ str_replace('_', ' ', $signal['signal'] ?? '') }}
                                        </div>
                                        <div class="sm:col-span-8">
                                            <div class="flex items-center gap-2.5">
                                                <div class="flex-1 bg-sand-200 rounded-full h-2 overflow-hidden">
                                                    <div class="h-2 rounded-full {{ ($signal['score'] ?? 0) > ($signal['max'] ?? 1) * 0.6 ? 'bg-emerald-600' : (($signal['score'] ?? 0) > ($signal['max'] ?? 1) * 0.3 ? 'bg-amber-500' : 'bg-red-500') }}"
                                                         style="width: {{ ($signal['max'] ?? 1) > 0 ? min(100, ($signal['score'] ?? 0) / ($signal['max'] ?? 1) * 100) : 0 }}%"></div>
                                                </div>
                                                <span class="font-mono text-[11px] font-semibold text-slate-600 w-11 text-right tabular-nums">{{ $signal['score'] ?? 0 }}/{{ $signal['max'] ?? 0 }}</span>
                                            </div>
                                            @if(!empty($signal['reason']))
                                                <p class="text-[11px] text-slate-600 mt-0.5">{{ $signal['reason'] }}</p>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-slate-500">No automated matches found for this case yet.</p>
                    @endforelse
                </div>
            </section>
        </div>

        {{-- Right Sticky Rail: Private Contact Phone, Specs, Staff Actions --}}
        <aside class="lg:col-span-5 lg:sticky lg:top-20 space-y-6">
            {{-- Private Reporter Contact Phone (Admin Only) --}}
            <div class="lf-card overflow-hidden border-signal-500/60">
                <div class="px-5 py-3 bg-navy-800 text-white flex items-center justify-between">
                    <h2 class="font-heading font-bold text-xs uppercase tracking-wider text-white">Reporter Contact (Staff Only)</h2>
                    <span class="text-[10px] font-bold uppercase px-2 py-0.5 rounded bg-amber-400 text-navy-950">Confidential</span>
                </div>
                <div class="p-5" x-data="{ copiedPhone: false }">
                    @if($report->contact_phone)
                        <p class="text-xs font-semibold text-slate-500 mb-1">Phone / WhatsApp Number</p>
                        <p class="font-mono text-2xl font-bold text-navy-900 tracking-tight">{{ $report->contact_phone }}</p>
                        <div class="flex flex-wrap gap-2 mt-4">
                            <a href="tel:{{ $cleanPhone }}" class="btn-navy !py-2 !px-3.5 !text-xs flex-1">
                                Call
                            </a>
                            <a href="https://wa.me/{{ $waPhone }}" target="_blank" rel="noopener"
                               class="inline-flex items-center justify-center px-3.5 py-2 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold flex-1 transition-colors">
                                WhatsApp
                            </a>
                            <button type="button"
                                    @click="navigator.clipboard.writeText('{{ $report->contact_phone }}').then(() => { copiedPhone = true; setTimeout(() => copiedPhone = false, 2000); })"
                                    class="btn-outline !py-2 !px-3 !text-xs">
                                <span x-text="copiedPhone ? 'Copied!' : 'Copy'"></span>
                            </button>
                        </div>
                    @else
                        <p class="text-sm font-medium text-slate-500">No phone number provided by reporter.</p>
                    @endif
                </div>
            </div>

            {{-- Case Metadata & Status Controls --}}
            <div class="lf-card p-6 space-y-5">
                <h2 class="font-heading font-bold text-sm text-navy-900">Case Details</h2>

                <dl class="divide-y divide-sand-200 border-y border-sand-200 text-sm">
                    <div class="py-2.5 flex justify-between gap-4">
                        <dt class="text-slate-500 font-medium">Category</dt>
                        <dd class="font-bold text-navy-900 text-right">{{ ucfirst(str_replace('_', ' ', $report->category)) }}</dd>
                    </div>
                    <div class="py-2.5 flex justify-between gap-4">
                        <dt class="text-slate-500 font-medium">Location</dt>
                        <dd class="font-bold text-navy-900 text-right">{{ $report->location }}</dd>
                    </div>
                    <div class="py-2.5 flex justify-between gap-4">
                        <dt class="text-slate-500 font-medium">Date Occurred</dt>
                        <dd class="font-mono text-xs font-bold text-navy-900 text-right">{{ $report->date_occurred->format('M d, Y') }}</dd>
                    </div>
                    <div class="py-2.5 flex justify-between gap-4">
                        <dt class="text-slate-500 font-medium">Source</dt>
                        <dd class="font-bold text-navy-900 text-right">{{ $report->is_anonymous ? 'Public Form' : ($report->user->name ?? 'Staff') }}</dd>
                    </div>
                    <div class="py-2.5 flex justify-between gap-4">
                        <dt class="text-slate-500 font-medium">Submitted</dt>
                        <dd class="text-xs font-semibold text-slate-600 text-right">{{ $report->created_at->diffForHumans() }}</dd>
                    </div>
                    @if($report->expires_at)
                        <div class="py-2.5 flex justify-between gap-4">
                            <dt class="text-slate-500 font-medium">Expires</dt>
                            <dd class="text-xs font-bold text-amber-800 text-right">{{ $report->expires_at->diffForHumans() }}</dd>
                        </div>
                    @endif
                </dl>

                {{-- Staff Status Actions --}}
                <div class="space-y-2.5">
                    @if($report->canTransitionTo(\App\Models\Report::STATUS_CLAIMED))
                        <form method="POST" action="{{ route('reports.status', $report) }}">
                            @csrf
                            <input type="hidden" name="status" value="claimed">
                            <button type="submit" class="btn-outline w-full !py-2 !text-xs">
                                Mark as Claimed (Owner Verified)
                            </button>
                        </form>
                    @endif

                    @if($report->canTransitionTo(\App\Models\Report::STATUS_RESOLVED))
                        <form method="POST" action="{{ route('reports.resolve', $report) }}"
                              onsubmit="return confirmFormSubmit(event, 'Mark Item as Returned?', 'Confirm this item has been handed back to its rightful owner.', 'Mark Returned')">
                            @csrf
                            <button type="submit" class="w-full py-2.5 px-4 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold transition-colors">
                                ✓ Mark as Returned / Resolved
                            </button>
                        </form>
                    @endif

                    <div class="flex items-center gap-2.5 pt-1">
                        <a href="{{ route('reports.edit', $report) }}" class="btn-outline !py-2 !px-4 !text-xs flex-1">Edit Case</a>
                        @if($report->status !== \App\Models\Report::STATUS_CLOSED)
                            <form method="POST" action="{{ route('reports.destroy', $report) }}"
                                  onsubmit="return confirmFormSubmit(event, 'Close Case #{{ $report->id }}?', 'Closing this case removes it from active staff matching.', 'Close Case')"
                                  class="flex-1">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn-danger !py-2 !px-4 !text-xs w-full">Close Case</button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        </aside>
    </div>
</div>
@endsection
