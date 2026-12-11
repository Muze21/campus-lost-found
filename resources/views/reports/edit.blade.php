@extends('layouts.app')
@section('title', 'Edit Report — Lost & Found Desk')

@section('content')
<div class="max-w-2xl mx-auto space-y-5">
    <div class="border-b border-sand-300 pb-4 flex items-end justify-between gap-4">
        <div>
            <h1 class="font-heading text-2xl sm:text-3xl font-extrabold text-navy-900">Edit Report</h1>
            <p class="text-sm text-slate-600 mt-0.5">Update item details, location, or private contact number.</p>
        </div>
        @if(!isset($isAnonymous))
            <a href="{{ route('reports.show', $report) }}" class="text-xs font-bold text-navy-800 hover:text-signal-600">← Back to Case</a>
        @endif
    </div>

    <div class="lf-card p-6 sm:p-8">
        <form method="POST" action="{{ isset($isAnonymous) ? route('anonymous.update', ['report' => $report, 'token' => $editToken ?? $report->edit_token ?? $report->anonymous_token]) : route('reports.update', $report) }}" class="space-y-5">
            @csrf
            @method('PUT')

            <div>
                <label for="title" class="block text-xs font-bold text-navy-900 mb-1.5">Item Title</label>
                <input type="text" name="title" id="title" value="{{ old('title', $report->title) }}" required
                       class="lf-input @error('title') lf-input-error @enderror">
                @error('title')
                    <p class="mt-1.5 text-xs font-semibold text-red-700">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="description" class="block text-xs font-bold text-navy-900 mb-1.5">Description</label>
                <textarea name="description" id="description" rows="4" required
                          class="lf-input @error('description') lf-input-error @enderror">{{ old('description', $report->description) }}</textarea>
                @error('description')
                    <p class="mt-1.5 text-xs font-semibold text-red-700">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="category" class="block text-xs font-bold text-navy-900 mb-1.5">Category</label>
                    <select name="category" id="category" required class="lf-input">
                        @foreach($categories as $cat)
                            <option value="{{ $cat }}" {{ old('category', $report->category) === $cat ? 'selected' : '' }}>{{ ucfirst(str_replace('_', ' ', $cat)) }}</option>
                        @endforeach
                    </select>
                    @error('category')
                        <p class="mt-1.5 text-xs font-semibold text-red-700">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="date_occurred" class="block text-xs font-bold text-navy-900 mb-1.5">Date</label>
                    <input type="date" name="date_occurred" id="date_occurred" value="{{ old('date_occurred', $report->date_occurred->format('Y-m-d')) }}" required max="{{ date('Y-m-d') }}"
                           class="lf-input @error('date_occurred') lf-input-error @enderror">
                    @error('date_occurred')
                        <p class="mt-1.5 text-xs font-semibold text-red-700">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="location" class="block text-xs font-bold text-navy-900 mb-1.5">Location</label>
                    <input type="text" name="location" id="location" value="{{ old('location', $report->location) }}" required
                           class="lf-input @error('location') lf-input-error @enderror">
                    @error('location')
                        <p class="mt-1.5 text-xs font-semibold text-red-700">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="contact_phone" class="block text-xs font-bold text-navy-900 mb-1.5">
                        Phone / WhatsApp (Staff Only)
                        @if($report->type === 'lost')
                            <span class="text-red-700">*</span>
                        @endif
                    </label>
                    <input type="tel" name="contact_phone" id="contact_phone" value="{{ old('contact_phone', $report->contact_phone) }}"
                           {{ $report->type === 'lost' ? 'required' : '' }} placeholder="e.g. 081234567890"
                           class="lf-input @error('contact_phone') lf-input-error @enderror">
                    @error('contact_phone')
                        <p class="mt-1.5 text-xs font-semibold text-red-700">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="flex items-center gap-3 pt-2">
                <button type="submit" class="btn-signal flex-1 !py-3">Save Changes</button>
                @if(isset($isAnonymous))
                    <a href="{{ route('home') }}" class="btn-outline !py-3">Cancel</a>
                @else
                    <a href="{{ route('reports.show', $report) }}" class="btn-outline !py-3">Cancel</a>
                @endif
            </div>
        </form>
    </div>
</div>
@endsection
