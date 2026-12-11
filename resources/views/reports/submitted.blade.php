@extends('layouts.app')
@section('title', 'Report Submitted — Lost & Found Desk')

@section('content')
<div class="max-w-2xl mx-auto py-4 space-y-6">
    <div class="lf-card overflow-hidden">
        <div class="bg-emerald-800 text-white px-6 py-6 sm:px-8">
            <div class="inline-flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-emerald-200 mb-1">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                Ticket Confirmed
            </div>
            <h1 class="font-heading text-2xl sm:text-3xl font-extrabold text-white">Report Received by Staff</h1>
            <p class="text-sm text-emerald-100 mt-1">
                Your submission has been securely logged. Our Lost &amp; Found team will review and match it against internal records.
            </p>
        </div>

        <div class="p-6 sm:p-8 space-y-6">
            {{-- Ticket Summary --}}
            <dl class="divide-y divide-sand-200 border-y border-sand-200 text-sm">
                <div class="py-3 flex justify-between gap-4">
                    <dt class="text-slate-500 font-medium">Reference Number</dt>
                    <dd class="font-mono font-bold text-navy-900">#{{ $ticket['id'] }}</dd>
                </div>
                <div class="py-3 flex justify-between gap-4">
                    <dt class="text-slate-500 font-medium">Report Type</dt>
                    <dd>
                        <span class="px-2.5 py-0.5 rounded text-xs font-bold uppercase text-white {{ $ticket['type'] === 'lost' ? 'bg-red-700' : 'bg-emerald-700' }}">
                            {{ $ticket['type'] }}
                        </span>
                    </dd>
                </div>
                <div class="py-3 flex justify-between gap-4">
                    <dt class="text-slate-500 font-medium">Item</dt>
                    <dd class="font-bold text-navy-900 text-right">{{ $ticket['title'] }}</dd>
                </div>
                <div class="py-3 flex justify-between gap-4">
                    <dt class="text-slate-500 font-medium">Category</dt>
                    <dd class="font-semibold text-navy-900">{{ ucfirst(str_replace('_', ' ', $ticket['category'])) }}</dd>
                </div>
                <div class="py-3 flex justify-between gap-4">
                    <dt class="text-slate-500 font-medium">Location</dt>
                    <dd class="font-semibold text-navy-900 text-right">{{ $ticket['location'] }}</dd>
                </div>
                <div class="py-3 flex justify-between gap-4">
                    <dt class="text-slate-500 font-medium">Date</dt>
                    <dd class="font-mono text-xs font-bold text-navy-900">{{ $ticket['date_occurred'] }}</dd>
                </div>
                <div class="py-3 flex justify-between gap-4">
                    <dt class="text-slate-500 font-medium">Contact Phone</dt>
                    <dd class="text-xs font-bold {{ $ticket['has_phone'] ? 'text-emerald-700' : 'text-slate-500' }}">
                        {{ $ticket['has_phone'] ? 'Saved privately (Staff only)' : 'Not provided' }}
                    </dd>
                </div>
            </dl>

            {{-- Private Edit Link --}}
            @if(!empty($ticket['edit_url']))
                <div class="rounded-lg bg-navy-800 text-white p-4 space-y-2.5" x-data="{ copied: false }">
                    <p class="font-heading font-bold text-xs uppercase tracking-wider text-amber-300">Private Edit Link</p>
                    <p class="text-xs text-slate-300 leading-relaxed">
                        Need to correct a detail later? Save this private link — it is shown only once.
                    </p>
                    <div class="flex flex-col sm:flex-row gap-2">
                        <input type="text" readonly value="{{ $ticket['edit_url'] }}"
                               class="flex-1 rounded-md bg-navy-950 border border-navy-700 px-3 py-2 font-mono text-xs text-amber-200 select-all focus:outline-none">
                        <button type="button"
                                @click="navigator.clipboard.writeText('{{ $ticket['edit_url'] }}').then(() => { copied = true; setTimeout(() => copied = false, 2000); })"
                                class="px-3.5 py-2 rounded-md bg-navy-700 hover:bg-navy-600 text-white text-xs font-bold shrink-0">
                            <span x-text="copied ? 'Copied!' : 'Copy Link'"></span>
                        </button>
                        <a href="{{ $ticket['edit_url'] }}" class="btn-signal !py-2 !px-3.5 !text-xs shrink-0">Edit</a>
                    </div>
                </div>
            @endif

            <div class="pt-2 flex flex-wrap items-center justify-between gap-3">
                <a href="{{ route('home') }}" class="btn-navy !py-2.5 !px-5 !text-xs">
                    ← Submit Another Report
                </a>
                <p class="text-xs text-slate-500">
                    For security, other items are visible only to staff.
                </p>
            </div>
        </div>
    </div>
</div>
@endsection
