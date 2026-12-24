@extends('layouts.app')

@section('title', 'Help & Support Center - BandhanHub Matrimony')
@section('meta_description', 'Get help with your BandhanHub account, profile privacy settings, verification, membership payments, or member safety reporting.')
@section('meta_keywords', 'BandhanHub help, matrimony support, customer care +91-9118045094, info@bandhanhub.in, support tickets')

@section('content')
    <section class="pt-28 pb-16 px-4 max-w-5xl mx-auto">
        <div class="text-center mb-12">
            <span class="inline-block py-1 px-4 rounded-full bg-gold/15 text-maroon text-xs font-bold tracking-wider uppercase mb-3">Support</span>
            <h1 class="font-serif text-3xl sm:text-4xl font-bold text-maroon mb-4">BandhanHub Help & Support</h1>
            <p class="text-gray-600 max-w-2xl mx-auto text-sm sm:text-base">
                Need help managing your matrimonial profile, subscription, or privacy settings? Reach our dedicated team directly.
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="bg-white rounded-2xl border border-gold/20 shadow-sm p-6">
                <h2 class="font-serif text-xl font-bold text-darkgray mb-2">Call or Email Support</h2>
                <p class="text-sm text-gray-600 mb-4">Speak directly with BandhanHub customer support.</p>
                <p class="text-sm font-semibold text-maroon"><a href="tel:+919118045094">+91 9118045094</a></p>
                <p class="text-sm text-gray-700 mt-1"><a href="mailto:info@bandhanhub.in">info@bandhanhub.in</a></p>
            </div>

            <div class="bg-white rounded-2xl border border-gold/20 shadow-sm p-6">
                <h2 class="font-serif text-xl font-bold text-darkgray mb-2">Quick Answers (FAQs)</h2>
                <p class="text-sm text-gray-600 mb-4">Learn how profile verification, privacy settings, and plans work.</p>
                <a href="{{ route('faq') }}" class="text-sm font-semibold text-maroon hover:underline">Browse FAQs &rarr;</a>
            </div>

            <div class="bg-white rounded-2xl border border-gold/20 shadow-sm p-6">
                <h2 class="font-serif text-xl font-bold text-darkgray mb-2">Submit an Inquiry</h2>
                <p class="text-sm text-gray-600 mb-4">Send us a message or open a support ticket from your dashboard.</p>
                <a href="{{ auth()->check() ? route('support.index') : route('contact') }}" class="text-sm font-semibold text-maroon hover:underline">Open Support &rarr;</a>
            </div>
        </div>
    </section>
@endsection
