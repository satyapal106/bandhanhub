@extends(auth()->check() ? 'layouts.dashboard' : 'layouts.app')

@section('title', 'Payment Failed - BandhanHub')
@section('meta_description', 'Your BandhanHub subscription payment could not be completed. Retry securely or contact support at info@bandhanhub.in.')
@section('meta_keywords', 'BandhanHub payment failed, retry subscription payment')
@section('robots', 'noindex, nofollow')
@section('page-title', 'Payment Failed')
@section('page-subtitle', 'Transaction could not be completed')

@section('content')
<section class="relative {{ auth()->check() ? 'p-2 sm:p-6' : 'bg-gradient-to-b from-[#FFFDF9] via-[#FFF9F2] to-[#FFF5EC] pt-28 pb-20 min-h-screen' }} flex items-center justify-center">
    
    <div class="max-w-xl mx-auto px-4 w-full relative z-10">
        
        <div class="bg-white rounded-3xl p-8 sm:p-10 border border-[#F2E2CF] shadow-2xl text-center relative overflow-hidden">
            <div class="absolute top-0 left-0 right-0 h-2 bg-gradient-to-r from-rose-400 via-rose-500 to-red-600"></div>

            {{-- Failed Cross Mark Badge --}}
            <div class="w-20 h-20 bg-rose-100 text-rose-600 rounded-full flex items-center justify-center mx-auto mb-6 shadow-inner border border-rose-200">
                <svg class="w-10 h-10 stroke-current fill-none stroke-[2.5]" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </div>

            <span class="inline-block bg-rose-50 text-rose-700 font-bold text-xs px-3.5 py-1 rounded-full uppercase tracking-wider border border-rose-200 mb-3">
                Payment Failed ❌
            </span>

            <h1 class="font-serif text-3xl font-bold text-gray-900 mb-3">
                Transaction Couldn't Be Completed
            </h1>

            @php
                $errorMessage = session('error') ?? request('error') ?? ($error ?? null);
            @endphp
            @if($errorMessage)
            <div class="bg-rose-50 border border-rose-200 text-rose-700 text-xs sm:text-sm rounded-xl p-3.5 mb-6 text-center font-medium">
                <strong>Reason:</strong> {{ $errorMessage }}
            </div>
            @endif

            <p class="text-gray-600 text-sm leading-relaxed mb-8">
                We were unable to process your payment. Don't worry, if any amount was deducted by your bank, it will be refunded to your account within 3-5 business days. Please try again or choose another payment method.
            </p>

            {{-- Action Buttons --}}
            <div class="flex flex-col sm:flex-row gap-3">
                <a href="{{ auth()->check() ? route('subscription.index') : route('membership') }}" class="flex-1 bg-gradient-to-r from-[#6B0518] to-[#8C001C] hover:from-[#8C001C] hover:to-[#A80727] text-white font-bold text-sm py-3.5 px-6 rounded-xl shadow-md transition-all text-center">
                    Try Checkout Again
                </a>
                <a href="{{ route('contact') }}" class="bg-white hover:bg-gray-50 text-gray-700 border border-gray-300 font-bold text-sm py-3.5 px-6 rounded-xl transition-all text-center">
                    Contact Support
                </a>
            </div>

        </div>

    </div>
</section>
@endsection
