@extends('layouts.dashboard')

@section('title', 'Raise Support Ticket')
@section('page-title', 'Raise Support Ticket')
@section('page-subtitle', 'Fill out the form below and our support team will get back to you shortly')

@section('content')
<div class="max-w-3xl mx-auto space-y-6 animate-fadeIn">
    <div class="bg-white rounded-2xl border border-gold/10 p-6 sm:p-8 shadow-sm">
        <div class="flex items-center justify-between pb-6 mb-6 border-b border-cream">
            <div>
                <h2 class="font-serif text-xl font-bold text-darkgray">Ticket Information</h2>
                <p class="text-xs text-gray-500 mt-1">Please provide clear details so we can resolve your query faster.</p>
            </div>
            <a href="{{ route('support.tickets.index') }}"
               class="text-xs font-semibold text-maroon hover:text-gold transition-colors flex items-center gap-1">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                <span>Back to Tickets</span>
            </a>
        </div>

        <form action="{{ route('support.tickets.store') }}" method="POST" class="space-y-6">
            @csrf

            {{-- Category & Priority --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <div>
                    <label class="block text-xs font-bold text-darkgray uppercase tracking-wider mb-2">Issue Category <span class="text-red-500">*</span></label>
                    <select name="category" required
                            class="w-full px-4 py-3 rounded-xl border border-gray-200 bg-cream/40 text-sm font-medium focus:outline-none focus:border-maroon focus:bg-white transition-all">
                        <option value="general" {{ old('category') == 'general' ? 'selected' : '' }}>General Inquiry</option>
                        <option value="billing" {{ old('category') == 'billing' ? 'selected' : '' }}>Billing & Subscription</option>
                        <option value="verification" {{ old('category') == 'verification' ? 'selected' : '' }}>Profile Verification</option>
                        <option value="technical" {{ old('category') == 'technical' ? 'selected' : '' }}>Technical Bug or Glitch</option>
                        <option value="account" {{ old('category') == 'account' ? 'selected' : '' }}>Account & Privacy</option>
                    </select>
                    @error('category') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold text-darkgray uppercase tracking-wider mb-2">Priority Level <span class="text-red-500">*</span></label>
                    <select name="priority" required
                            class="w-full px-4 py-3 rounded-xl border border-gray-200 bg-cream/40 text-sm font-medium focus:outline-none focus:border-maroon focus:bg-white transition-all">
                        <option value="low" {{ old('priority') == 'low' ? 'selected' : '' }}>Low — General question</option>
                        <option value="medium" {{ old('priority', 'medium') == 'medium' ? 'selected' : '' }}>Medium — Normal support needed</option>
                        <option value="high" {{ old('priority') == 'high' ? 'selected' : '' }}>High — Feature blocking / Payment issue</option>
                        <option value="urgent" {{ old('priority') == 'urgent' ? 'selected' : '' }}>Urgent — Critical account problem</option>
                    </select>
                    @error('priority') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            {{-- Subject --}}
            <div>
                <label class="block text-xs font-bold text-darkgray uppercase tracking-wider mb-2">Subject <span class="text-red-500">*</span></label>
                <input type="text" name="subject" value="{{ old('subject') }}" required placeholder="e.g. Payment deducted but subscription not active"
                       class="w-full px-4 py-3 rounded-xl border border-gray-200 bg-cream/40 text-sm font-medium focus:outline-none focus:border-maroon focus:bg-white transition-all">
                @error('subject') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>

            {{-- Message --}}
            <div>
                <label class="block text-xs font-bold text-darkgray uppercase tracking-wider mb-2">Message / Detailed Explanation <span class="text-red-500">*</span></label>
                <textarea name="message" rows="6" required placeholder="Please explain what happened, steps to reproduce, or transaction details..."
                          class="w-full px-4 py-3 rounded-xl border border-gray-200 bg-cream/40 text-sm font-medium focus:outline-none focus:border-maroon focus:bg-white transition-all">{{ old('message') }}</textarea>
                @error('message') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>

            {{-- Submit --}}
            <div class="pt-4 border-t border-cream flex items-center justify-end gap-3">
                <a href="{{ route('support.tickets.index') }}" class="px-6 py-2.5 rounded-full text-sm font-semibold text-gray-600 hover:bg-cream transition-colors">
                    Cancel
                </a>
                <button type="submit" class="bg-maroon text-white px-7 py-3 rounded-full text-sm font-bold shadow-lg hover:bg-gold hover:text-darkgray transition-all">
                    Submit Support Ticket →
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
