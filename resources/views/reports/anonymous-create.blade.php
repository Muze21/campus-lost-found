@extends('layouts.app')
@section('title', 'Lost & Found Desk — Submit a Report')
@section('description', 'Report a lost or found item directly to our Lost & Found staff desk. No account required.')

@section('hero')
<section class="bg-navy-800 text-white border-b-4 border-signal-500">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-12">
        <div class="max-w-2xl">
            <h1 class="font-heading text-3xl sm:text-4xl font-extrabold text-white leading-tight">
                Lost or found an item?
            </h1>
            <p class="mt-2.5 text-sm sm:text-base text-slate-300 leading-relaxed">
                Submit a report directly to our Lost &amp; Found desk below — no login required. All item inventories and contact numbers are kept private and verified exclusively by our staff.
            </p>
        </div>
    </div>
</section>
@endsection

@section('content')
@php
    $selectedType = old('type', request('type', 'lost'));
    $selectedCategory = old('category', request('category'));
@endphp

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start" x-data="{ reportType: '{{ $selectedType }}' }">
    {{-- Public Submission Form --}}
    <div class="lg:col-span-8 lf-card p-6 sm:p-8">
        <form method="POST" action="{{ route('anonymous.store') }}" class="space-y-5">
            @csrf

            <div>
                <label class="block text-xs font-bold text-navy-900 mb-2">What are you reporting?</label>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <label class="flex items-center gap-3 p-4 rounded-lg bg-sand-50 border-2 border-sand-300 cursor-pointer hover:border-navy-700 has-[:checked]:border-red-700 has-[:checked]:bg-red-50 transition-colors">
                        <input type="radio" name="type" value="lost" x-model="reportType" {{ $selectedType === 'lost' ? 'checked' : '' }} required class="accent-red-700 w-4 h-4">
                        <div>
                            <span class="block text-sm font-bold text-navy-900">I lost something</span>
                            <span class="block text-xs text-slate-600">Report a missing belonging</span>
                        </div>
                    </label>
                    <label class="flex items-center gap-3 p-4 rounded-lg bg-sand-50 border-2 border-sand-300 cursor-pointer hover:border-navy-700 has-[:checked]:border-emerald-700 has-[:checked]:bg-emerald-50 transition-colors">
                        <input type="radio" name="type" value="found" x-model="reportType" {{ $selectedType === 'found' ? 'checked' : '' }} class="accent-emerald-700 w-4 h-4">
                        <div>
                            <span class="block text-sm font-bold text-navy-900">I found something</span>
                            <span class="block text-xs text-slate-600">Report a found item to staff</span>
                        </div>
                    </label>
                </div>
                @error('type')
                    <p class="mt-1.5 text-xs font-semibold text-red-700">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="title" class="block text-xs font-bold text-navy-900 mb-1.5">Item Name / Title</label>
                <input type="text" name="title" id="title" value="{{ old('title') }}" required placeholder="e.g. Black Leather Wallet, iPhone 15, Honda Motorcycle Key"
                       class="lf-input @error('title') lf-input-error @enderror">
                @error('title')
                    <p class="mt-1.5 text-xs font-semibold text-red-700">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="description" class="block text-xs font-bold text-navy-900 mb-1.5">Detailed Description</label>
                <textarea name="description" id="description" rows="4" required placeholder="Describe color, brand, unique marks, stickers, or contents so staff can verify ownership..."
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
                    <label for="date_occurred" class="block text-xs font-bold text-navy-900 mb-1.5">Date Lost or Found</label>
                    <input type="date" name="date_occurred" id="date_occurred" value="{{ old('date_occurred', date('Y-m-d')) }}" required max="{{ date('Y-m-d') }}"
                           class="lf-input @error('date_occurred') lf-input-error @enderror">
                    @error('date_occurred')
                        <p class="mt-1.5 text-xs font-semibold text-red-700">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div>
                <label for="location" class="block text-xs font-bold text-navy-900 mb-1.5">Location</label>
                <input type="text" name="location" id="location" value="{{ old('location') }}" required placeholder="e.g. Library 2nd Floor, Main Cafeteria, Parking Lot B"
                       class="lf-input @error('location') lf-input-error @enderror">
                @error('location')
                    <p class="mt-1.5 text-xs font-semibold text-red-700">{{ $message }}</p>
                @enderror
            </div>

            {{-- Contact Phone / WhatsApp (Required for Lost, Optional for Found, Strictly Admin-Only) --}}
            <div class="rounded-lg border p-4 transition-colors"
                 :class="reportType === 'lost' ? 'bg-signal-50/70 border-signal-500/50' : 'bg-sand-50 border-sand-300'">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-1.5">
                    <label for="contact_phone" class="text-xs font-bold text-navy-900">
                        Phone / WhatsApp Number
                        <span x-show="reportType === 'lost'" class="text-red-700">*</span>
                    </label>
                </div>
                <input type="tel" name="contact_phone" id="contact_phone" value="{{ old('contact_phone') }}"
                       :required="reportType === 'lost'"
                       placeholder="e.g. 081234567890"
                       class="lf-input !bg-white @error('contact_phone') lf-input-error @enderror">
                <p class="mt-1.5 text-[11px] text-slate-600" x-show="reportType === 'lost'">
                    <strong>Required for Lost reports:</strong> Only authorized Lost &amp; Found staff can see this number to contact you if a match is found.
                </p>
                <p class="mt-1.5 text-[11px] text-slate-600" x-show="reportType === 'found'" x-cloak>
                    <strong>Optional for Found reports:</strong> Leave your number in case staff need to follow up about handover. Never shown publicly.
                </p>
                @error('contact_phone')
                    <p class="mt-1.5 text-xs font-semibold text-red-700">{{ $message }}</p>
                @enderror
            </div>

            <div class="pt-2">
                <button type="submit" class="btn-signal w-full !py-3">
                    Submit Report to Staff
                </button>
            </div>
        </form>
    </div>

    {{-- Privacy & Process Info Rail --}}
    <aside class="lg:col-span-4 space-y-4">
        <div class="lf-card p-5 space-y-3">
            <h2 class="font-heading font-bold text-sm text-navy-900">How We Protect Lost Property</h2>
            <ul class="space-y-2.5 text-xs text-slate-600 leading-relaxed">
                <li class="flex items-start gap-2.5">
                    <span class="w-5 h-5 rounded bg-navy-800 text-white font-mono text-[11px] font-bold flex items-center justify-center shrink-0 mt-0.5">1</span>
                    <span><strong>No Public Inventory:</strong> To prevent false claims and theft, lists of lost and found items are restricted to authorized Lost &amp; Found staff only.</span>
                </li>
                <li class="flex items-start gap-2.5">
                    <span class="w-5 h-5 rounded bg-signal-500 text-white font-mono text-[11px] font-bold flex items-center justify-center shrink-0 mt-0.5">2</span>
                    <span><strong>Automatic Matching:</strong> Your report is immediately scored against staff records by category, location, date, and description.</span>
                </li>
                <li class="flex items-start gap-2.5">
                    <span class="w-5 h-5 rounded bg-emerald-700 text-white font-mono text-[11px] font-bold flex items-center justify-center shrink-0 mt-0.5">3</span>
                    <span><strong>Direct Staff Contact:</strong> When a match is verified, our staff will call or message the private phone number you provided.</span>
                </li>
            </ul>
        </div>

        <div class="rounded-xl bg-sand-100 border border-sand-300 p-5 space-y-2">
            <h3 class="font-heading font-bold text-xs uppercase tracking-wider text-navy-900">Privacy Guarantee</h3>
            <p class="text-xs text-slate-600 leading-relaxed">
                Your phone number and report details are encrypted in transit and accessible only to logged-in Lost &amp; Found personnel. Reports expire automatically after 30 days.
            </p>
        </div>
    </aside>
</div>
@endsection
