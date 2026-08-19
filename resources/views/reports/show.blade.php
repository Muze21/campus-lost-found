@extends('layouts.app')
@section('title', $report->title . ' — Campus Lost & Found')

@section('content')
<div class="space-y-6">
    {{-- Anonymous Edit Link Banner --}}
    @if(session('edit_url'))
        <div class="p-4 bg-purple-50 border border-purple-200 rounded-xl shadow-sm">
            <h3 class="font-bold text-sm text-purple-900 mb-1">🔐 Save Your Anonymous Edit Link</h3>
            <p class="text-xs text-purple-700 mb-2">Because this is an anonymous report without an account, save this direct link to edit your report in the future:</p>
            <div class="flex items-center gap-2">
                <input type="text" readonly value="{{ session('edit_url') }}" class="w-full text-xs font-mono bg-white border border-purple-300 rounded-lg px-3 py-2 text-purple-900 select-all">
                <a href="{{ session('edit_url') }}" class="shrink-0 px-3 py-2 bg-purple-600 hover:bg-purple-700 text-white font-medium text-xs rounded-lg transition">Edit Now</a>
            </div>
        </div>
    @endif

    {{-- Report Header --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        @if($report->image_path)
            <div class="h-64 overflow-hidden">
                <img src="{{ Storage::url($report->image_path) }}" alt="{{ $report->title }}" class="w-full h-full object-cover">
            </div>
        @endif
        <div class="p-6 sm:p-8">
            <div class="flex flex-wrap items-center gap-2 mb-3">
                <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium {{ $report->type === 'lost' ? 'bg-red-100 text-red-800' : 'bg-green-100 text-green-800' }}">
                    {{ ucfirst($report->type) }}
                </span>
                <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-gray-100 text-gray-700">
                    {{ ucfirst(str_replace('_', ' ', $report->category)) }}
                </span>
                <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium
                    {{ $report->status === 'open' ? 'bg-blue-100 text-blue-800' : '' }}
                    {{ $report->status === 'claimed' ? 'bg-yellow-100 text-yellow-800' : '' }}
                    {{ $report->status === 'resolved' ? 'bg-green-100 text-green-800' : '' }}
                    {{ $report->status === 'closed' ? 'bg-gray-200 text-gray-600' : '' }}
                ">{{ ucfirst($report->status) }}</span>
                @if($report->is_anonymous)
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-purple-100 text-purple-700">Anonymous</span>
                @endif
                @if($report->expires_at)
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-orange-100 text-orange-700">
                        Expires {{ $report->expires_at->diffForHumans() }}
                    </span>
                @endif
            </div>

            <h1 class="text-2xl font-bold text-gray-900 mb-2">{{ $report->title }}</h1>

            <div class="flex flex-wrap items-center gap-4 text-sm text-gray-500 mb-4">
                <span>📍 {{ $report->location }}</span>
                <span>📅 {{ $report->date_occurred->format('M d, Y') }}</span>
                <span>👤 {{ $report->is_anonymous ? 'Anonymous' : ($report->user->name ?? 'Unknown') }}</span>
                <span>🕐 Posted {{ $report->created_at->diffForHumans() }}</span>
            </div>

            <div class="prose prose-sm max-w-none text-gray-700">
                <p>{{ $report->description }}</p>
            </div>

            {{-- Action Buttons --}}
            <div class="flex flex-wrap gap-3 mt-6 pt-6 border-t border-gray-100">
                @auth
                    @can('update', $report)
                        <a href="{{ route('reports.edit', $report) }}" class="inline-flex items-center px-4 py-2 text-sm font-medium text-indigo-600 bg-indigo-50 rounded-lg hover:bg-indigo-100 transition">Edit</a>
                    @endcan
                    @can('delete', $report)
                        <form method="POST" action="{{ route('reports.destroy', $report) }}" onsubmit="return confirm('Are you sure you want to close this report?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="inline-flex items-center px-4 py-2 text-sm font-medium text-red-600 bg-red-50 rounded-lg hover:bg-red-100 transition">Close Report</button>
                        </form>
                    @endcan
                @endauth

                @if($report->is_anonymous)
                    @php
                        $tokens = session('anonymous_tokens', []);
                        $currentToken = session('edit_token') ?? $tokens[$report->id] ?? $report->edit_token ?? $report->anonymous_token ?? null;
                    @endphp
                    @if($currentToken)
                        <a href="{{ route('anonymous.edit', ['report' => $report, 'token' => $currentToken]) }}" class="inline-flex items-center px-4 py-2 text-sm font-medium text-purple-700 bg-purple-50 rounded-lg hover:bg-purple-100 transition">Edit (Anonymous)</a>
                    @endif
                @endif
            </div>
        </div>
    </div>

    {{-- Claim Section (only for found items) --}}
    @if($report->type === 'found')
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 sm:p-8">
            <h2 class="text-lg font-bold text-gray-900 mb-4">Claims</h2>

            @auth
                @if($report->isClaimable() && !$userClaim && $report->user_id !== auth()->id())
                    <form method="POST" action="{{ route('claims.store', $report) }}" class="mb-6 p-4 bg-gray-50 rounded-lg border border-gray-200">
                        @csrf
                        <label for="claim_description" class="block text-sm font-medium text-gray-700 mb-1">Is this your item? Describe it to claim.</label>
                        <textarea name="description" id="claim_description" rows="3" required placeholder="Describe identifying features to prove this is yours..."
                            class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none mb-3 @error('description') border-red-500 @enderror">{{ old('description') }}</textarea>
                        @error('description')
                            <p class="mb-2 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                        <button type="submit" class="inline-flex items-center px-4 py-2 text-sm font-medium text-white bg-green-600 rounded-lg hover:bg-green-700 transition">Submit Claim</button>
                    </form>
                @elseif($userClaim)
                    <div class="mb-6 p-4 bg-blue-50 rounded-lg border border-blue-200">
                        <p class="text-sm text-blue-800">
                            You have submitted a claim (status: <strong>{{ $userClaim->status }}</strong>).
                            @if($userClaim->isPending())
                                <form method="POST" action="{{ route('claims.cancel', $userClaim) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="text-red-600 hover:text-red-700 font-medium underline ml-1">Cancel Claim</button>
                                </form>
                            @endif
                        </p>
                    </div>
                @elseif(!$report->isClaimable())
                    <div class="mb-6 p-4 bg-gray-50 rounded-lg border border-gray-200">
                        <p class="text-sm text-gray-600">This item is no longer available for claims.</p>
                    </div>
                @endif
            @else
                <div class="mb-6 p-4 bg-gray-50 rounded-lg border border-gray-200">
                    <p class="text-sm text-gray-600"><a href="{{ route('login') }}" class="text-indigo-600 font-medium hover:underline">Sign in</a> to submit a claim.</p>
                </div>
            @endauth

            {{-- Existing Claims (visible to report owner and admin) --}}
            @auth
                @if(auth()->id() === $report->user_id || auth()->user()->is_admin)
                    @if($report->claims->isEmpty())
                        <p class="text-sm text-gray-500">No claims yet.</p>
                    @else
                        <div class="space-y-3">
                            @foreach($report->claims as $claim)
                                <div class="p-4 rounded-lg border {{ $claim->status === 'approved' ? 'border-green-200 bg-green-50' : ($claim->status === 'rejected' ? 'border-red-200 bg-red-50' : 'border-gray-200 bg-gray-50') }}">
                                    <div class="flex items-center justify-between mb-2">
                                        <div>
                                            <span class="font-medium text-sm text-gray-900">{{ $claim->user->name }}</span>
                                            <span class="text-xs text-gray-500 ml-2">{{ $claim->created_at->diffForHumans() }}</span>
                                        </div>
                                        <span class="text-xs font-medium px-2 py-0.5 rounded
                                            {{ $claim->status === 'pending' ? 'bg-yellow-100 text-yellow-800' : '' }}
                                            {{ $claim->status === 'approved' ? 'bg-green-100 text-green-800' : '' }}
                                            {{ $claim->status === 'rejected' ? 'bg-red-100 text-red-800' : '' }}
                                            {{ $claim->status === 'cancelled' ? 'bg-gray-200 text-gray-600' : '' }}
                                        ">{{ ucfirst($claim->status) }}</span>
                                    </div>
                                    <p class="text-sm text-gray-700">{{ $claim->description }}</p>

                                    @if($claim->isPending())
                                        <div class="flex gap-2 mt-3">
                                            <form method="POST" action="{{ route('claims.approve', $claim) }}">
                                                @csrf
                                                <button type="submit" class="px-3 py-1.5 text-xs font-medium text-white bg-green-600 rounded-lg hover:bg-green-700 transition">Approve</button>
                                            </form>
                                            <form method="POST" action="{{ route('claims.reject', $claim) }}">
                                                @csrf
                                                <button type="submit" class="px-3 py-1.5 text-xs font-medium text-white bg-red-600 rounded-lg hover:bg-red-700 transition">Reject</button>
                                            </form>
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                @endif
            @endauth
        </div>
    @endif

    {{-- Matches Section --}}
    @if($matches->isNotEmpty())
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 sm:p-8">
            <h2 class="text-lg font-bold text-gray-900 mb-4">Potential Matches</h2>

            <div class="space-y-4">
                @foreach($matches as $match)
                    @php
                        $otherReport = $report->type === 'lost' ? $match->foundReport : $match->lostReport;
                    @endphp
                    <div class="p-4 rounded-lg border border-gray-200 hover:border-indigo-200 transition">
                        <div class="flex items-start justify-between mb-2">
                            <div>
                                <a href="{{ route('reports.show', $otherReport) }}" class="font-medium text-indigo-600 hover:text-indigo-700">{{ $otherReport->title }}</a>
                                <p class="text-xs text-gray-500 mt-0.5">{{ ucfirst($otherReport->type) }} · {{ $otherReport->location }} · {{ $otherReport->date_occurred->format('M d, Y') }}</p>
                            </div>
                            <div class="flex items-center space-x-2">
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-bold
                                    {{ $match->score >= 75 ? 'bg-green-100 text-green-800' : '' }}
                                    {{ $match->score >= 50 && $match->score < 75 ? 'bg-yellow-100 text-yellow-800' : '' }}
                                    {{ $match->score < 50 ? 'bg-gray-100 text-gray-700' : '' }}
                                ">{{ $match->score }}/100</span>
                            </div>
                        </div>

                        {{-- Match Explanation --}}
                        <div class="mt-3 space-y-1">
                            @foreach($match->explanation ?? [] as $signal)
                                <div class="flex items-center text-xs">
                                    <div class="w-28 text-gray-500 font-medium capitalize">{{ str_replace('_', ' ', $signal['signal'] ?? '') }}</div>
                                    <div class="flex-1">
                                        <div class="flex items-center gap-2">
                                            <div class="flex-1 bg-gray-200 rounded-full h-1.5">
                                                <div class="h-1.5 rounded-full {{ ($signal['score'] ?? 0) > ($signal['max'] ?? 1) * 0.6 ? 'bg-green-500' : (($signal['score'] ?? 0) > ($signal['max'] ?? 1) * 0.3 ? 'bg-yellow-500' : 'bg-red-400') }}"
                                                     style="width: {{ ($signal['max'] ?? 1) > 0 ? min(100, ($signal['score'] ?? 0) / ($signal['max'] ?? 1) * 100) : 0 }}%"></div>
                                            </div>
                                            <span class="text-gray-400 w-12 text-right">{{ $signal['score'] ?? 0 }}/{{ $signal['max'] ?? 0 }}</span>
                                        </div>
                                        <p class="text-gray-500 mt-0.5">{{ $signal['reason'] ?? '' }}</p>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>
@endsection
