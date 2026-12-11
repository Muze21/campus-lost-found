@extends('layouts.app')
@section('title', 'Log Walk-in Item — Staff Console')

@section('content')
@php
    $selectedType = old('type', request('type', 'found'));
    $selectedCategory = old('category', request('category'));
@endphp
<div class="max-w-2xl mx-auto space-y-5" x-data="{ reportType: '{{ $selectedType }}' }">
    <div class="border-b border-sand-300 pb-4 flex items-end justify-between gap-4">
        <div>
            <h1 class="font-heading text-2xl sm:text-3xl font-extrabold text-navy-900">Log Walk-in Lost / Found Item</h1>
            <p class="text-sm text-slate-600 mt-0.5">Record an item brought directly to the Lost &amp; Found desk.</p>
        </div>
        <a href="{{ route('admin.reports') }}" class="text-xs font-bold text-navy-800 hover:text-signal-600">← Back to Inventory</a>
    </div>

    <div class="lf-card p-6 sm:p-8">
        <form method="POST" action="{{ route('reports.store') }}" class="space-y-5">
            @csrf

            <div>
                <label class="block text-xs font-bold text-navy-900 mb-2">Report Type</label>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <label class="flex items-center gap-3 p-4 rounded-lg bg-sand-50 border-2 border-sand-300 cursor-pointer hover:border-navy-700 has-[:checked]:border-red-700 has-[:checked]:bg-red-50 transition-colors">
                        <input type="radio" name="type" value="lost" x-model="reportType" {{ $selectedType === 'lost' ? 'checked' : '' }} required class="accent-red-700 w-4 h-4">
                        <div>
                            <span class="block text-sm font-bold text-navy-900">Lost Item</span>
                            <span class="block text-xs text-slate-600">Owner reported missing</span>
                        </div>
                    </label>
                    <label class="flex items-center gap-3 p-4 rounded-lg bg-sand-50 border-2 border-sand-300 cursor-pointer hover:border-navy-700 has-[:checked]:border-emerald-700 has-[:checked]:bg-emerald-50 transition-colors">
                        <input type="radio" name="type" value="found" x-model="reportType" {{ $selectedType === 'found' ? 'checked' : '' }} class="accent-emerald-700 w-4 h-4">
                        <div>
                            <span class="block text-sm font-bold text-navy-900">Found Item</span>
                            <span class="block text-xs text-slate-600">Turned in at desk</span>
                        </div>
                    </label>
                </div>
                @error('type')
                    <p class="mt-1.5 text-xs font-semibold text-red-700">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="title" class="block text-xs font-bold text-navy-900 mb-1.5">Item Title</label>
                <input type="text" name="title" id="title" value="{{ old('title') }}" required placeholder="e.g. Black Sony Headphones"
                       class="lf-input @error('title') lf-input-error @enderror">
                @error('title')
                    <p class="mt-1.5 text-xs font-semibold text-red-700">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="description" class="block text-xs font-bold text-navy-900 mb-1.5">Description</label>
                <textarea name="description" id="description" rows="4" required placeholder="Color, brand, serial marks, distinguishing details..."
                          class="lf-input @error('description') lf-input-error @enderror">{{ old('description') }}</textarea>
                @error('description')
                    <p class="mt-1.5 text-xs font-semibold text-red-700">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="category" class="block text-xs font-bold text-navy-900 mb-1.5">Category</label>
                    <select name="category" id="category" required class="lf-input @error('category') lf-input-error @enderror">
                        <option value="">Select category</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat }}" {{ $selectedCategory === $cat ? 'selected' : '' }}>{{ ucfirst(str_replace('_', ' ', $cat)) }}</option>
                        @endforeach
                    </select>
                    @error('category')
                        <p class="mt-1.5 text-xs font-semibold text-red-700">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="date_occurred" class="block text-xs font-bold text-navy-900 mb-1.5">Date</label>
                    <input type="date" name="date_occurred" id="date_occurred" value="{{ old('date_occurred', date('Y-m-d')) }}" required max="{{ date('Y-m-d') }}"
                           class="lf-input @error('date_occurred') lf-input-error @enderror">
                    @error('date_occurred')
                        <p class="mt-1.5 text-xs font-semibold text-red-700">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="location" class="block text-xs font-bold text-navy-900 mb-1.5">Location</label>
                    <input type="text" name="location" id="location" value="{{ old('location') }}" required placeholder="e.g. Library 2nd Floor"
                           class="lf-input @error('location') lf-input-error @enderror">
                    @error('location')
                        <p class="mt-1.5 text-xs font-semibold text-red-700">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="contact_phone" class="block text-xs font-bold text-navy-900 mb-1.5">
                        Reporter Phone / WhatsApp
                        <span x-show="reportType === 'lost'" class="text-red-700">*</span>
                    </label>
                    <input type="tel" name="contact_phone" id="contact_phone" value="{{ old('contact_phone') }}"
                           :required="reportType === 'lost'" placeholder="e.g. 081234567890"
                           class="lf-input @error('contact_phone') lf-input-error @enderror">
                    @error('contact_phone')
                        <p class="mt-1.5 text-xs font-semibold text-red-700">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="pt-2">
                <button type="submit" class="btn-signal w-full !py-3">Save Item to Inventory</button>
            </div>
        </form>
    </div>
</div>
@endsection
