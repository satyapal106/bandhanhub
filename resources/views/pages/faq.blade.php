@extends('layouts.app')

@section('title', 'Frequently Asked Questions (FAQ) - BandhanHub')
@section('meta_description', 'Find answers to common questions about BandhanHub registration, profile verification, privacy controls, membership plans, and member safety.')
@section('meta_keywords', 'BandhanHub FAQ, matrimony help, profile verification questions, photo privacy help, membership plans FAQ')
@section('schema_type', 'FAQPage')

@php
    $faqItems = [
        [
            'category' => 'Getting Started',
            'question' => 'How do I create a profile on BandhanHub?',
            'answer'   => 'You can easily sign up by entering your basic information, mobile number with OTP verification, and creating a strong password.',
        ],
        [
            'category' => 'Profile & Privacy',
            'question' => 'Who can see my photos and contact details?',
            'answer'   => 'You have 100% control over your privacy settings. You can choose whether your photos and contact details are visible to all members, only approved interests, or premium members.',
        ],
        [
            'category' => 'Profile Verification',
            'question' => 'How does profile verification work?',
            'answer'   => 'Profiles can be verified by completing mobile OTP verification and submitting a valid Government ID or live selfie. Verified profiles receive a trust badge and higher visibility.',
        ],
        [
            'category' => 'Memberships & Payments',
            'question' => 'What payment methods are supported for premium plans?',
            'answer'   => 'We accept UPI (Google Pay, PhonePe, Paytm), Credit/Debit cards, Net Banking, and Paytm Wallets via secure Razorpay and Paytm gateways.',
        ],
        [
            'category' => 'Safety & Support',
            'question' => 'How do I report or block a suspicious member?',
            'answer'   => 'On any profile or chat screen, tap the options menu to block or report the member. Our moderation team reviews all reports promptly.',
        ],
    ];
@endphp

@push('schema')
@php
    $faqEntities = [];
    foreach ($faqItems as $item) {
        $faqEntities[] = [
            '@type' => 'Question',
            'name'  => $item['question'],
            'acceptedAnswer' => [
                '@type' => 'Answer',
                'text'  => $item['answer'],
            ],
        ];
    }
    $faqSchema = [
        '@context'   => 'https://schema.org',
        '@type'      => 'FAQPage',
        'mainEntity' => $faqEntities,
    ];
@endphp
<script type="application/ld+json">{!! json_encode($faqSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endpush

@section('content')
    <section class="pt-28 pb-16 px-4 max-w-4xl mx-auto">
        <div class="text-center mb-12">
            <span class="inline-block py-1 px-4 rounded-full bg-gold/15 text-maroon text-xs font-bold tracking-wider uppercase mb-3">Help Center</span>
            <h1 class="font-serif text-3xl sm:text-4xl font-bold text-maroon mb-4">Frequently Asked Questions</h1>
            <p class="text-gray-600 max-w-2xl mx-auto text-sm sm:text-base">
                Everything you need to know about creating your BandhanHub profile, privacy controls, verification, and memberships.
            </p>
        </div>

        <div class="space-y-4">
            @foreach($faqItems as $faq)
                <div class="bg-white rounded-2xl border border-gold/20 shadow-sm p-6">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-gold">{{ $faq['category'] }}</span>
                    <h2 class="font-serif text-lg font-bold text-darkgray mt-1 mb-2">{{ $faq['question'] }}</h2>
                    <p class="text-sm text-gray-600 leading-relaxed">{{ $faq['answer'] }}</p>
                </div>
            @endforeach
        </div>

        <div class="mt-10 bg-maroon/5 border border-maroon/15 rounded-2xl p-6 text-center">
            <p class="text-sm text-gray-700 mb-3">Still need assistance from our team?</p>
            <a href="{{ route('contact') }}" class="inline-flex items-center px-6 py-2.5 rounded-xl bg-maroon text-white text-sm font-semibold hover:bg-maroon/90 transition">
                Contact BandhanHub Support
            </a>
        </div>
    </section>
@endsection
