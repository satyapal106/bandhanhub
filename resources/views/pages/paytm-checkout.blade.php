@extends(auth()->check() ? 'layouts.dashboard' : 'layouts.app')

@section('title', 'Paytm Checkout - BandhanHub')
@section('meta_description', 'Secure Paytm payment processing for your BandhanHub matrimonial membership subscription.')
@section('meta_keywords', 'BandhanHub Paytm checkout, matrimony payment gateway')
@section('robots', 'noindex, nofollow')
@section('page-title', 'Processing Paytm Checkout')
@section('page-subtitle', 'Connecting securely with Paytm Payment Gateway')

@section('content')
<section class="relative {{ auth()->check() ? 'p-2 sm:p-4' : 'bg-gradient-to-b from-[#FFFDF9] via-[#FFF9F2] to-[#FFF5EC] pt-24 lg:pt-28 pb-20 min-h-screen' }}">
    <div class="max-w-2xl mx-auto px-4 sm:px-6 relative z-10 text-center">
        
        <div class="bg-white rounded-3xl p-8 sm:p-10 border border-[#F2E2CF] shadow-2xl relative overflow-hidden">
            <div class="absolute top-0 left-0 right-0 h-1.5 bg-gradient-to-r from-[#002E6E] via-[#00BAF2] to-[#002E6E]"></div>

            <div class="w-16 h-16 bg-[#F0F8FF] rounded-2xl flex items-center justify-center mx-auto mb-6 border border-[#BCE4FA]">
                <svg class="w-10 h-10 text-[#002E6E]" viewBox="0 0 24 24" fill="currentColor">
                    <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-1 14.5v-9l6 4.5-6 4.5z"/>
                </svg>
            </div>

            <span class="inline-block bg-[#EBF7FD] text-[#0082C8] text-xs font-bold px-3 py-1 rounded-full uppercase tracking-wider mb-2">
                Paytm Secure Gateway
            </span>
            <h1 class="font-serif text-2xl sm:text-3xl font-bold text-gray-900 mb-2">
                Redirecting to Paytm Checkout...
            </h1>
            <p class="text-sm text-gray-600 mb-6">
                Please wait while we connect securely to Paytm to complete your subscription for 
                <span class="font-bold text-[#6B0518]">{{ $subscription->plan_name }}</span>.
            </p>

            <div class="bg-[#FBF8F3] border border-[#F2E2CF] rounded-2xl p-5 mb-6 text-left text-sm space-y-2">
                <div class="flex justify-between">
                    <span class="text-gray-500">Order ID:</span>
                    <span class="font-mono font-bold text-gray-800">{{ $orderId }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-500">Plan:</span>
                    <span class="font-bold text-gray-800">{{ $subscription->plan_name }} ({{ \App\Models\Plan::formatBillingCycle($subscription->billing_cycle, $subscription->duration_days) }})</span>
                </div>
                <div class="flex justify-between text-base border-t border-gray-200 pt-2 mt-2">
                    <span class="font-bold text-gray-900">Total Payable:</span>
                    <span class="font-bold text-[#002E6E]">₹{{ number_format($amount, 2) }}</span>
                </div>
            </div>

            <div class="flex items-center justify-center gap-3 py-2 text-sm text-gray-500">
                <svg class="animate-spin h-5 w-5 text-[#00BAF2]" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                </svg>
                <span>Opening secure Paytm cashier...</span>
            </div>

            <div class="mt-6">
                <button type="button" id="paytm-manual-btn" class="w-full bg-[#002E6E] hover:bg-[#001D47] text-white font-bold py-3.5 px-6 rounded-xl transition shadow-lg">
                    Click here if checkout does not open automatically
                </button>
            </div>

            <p class="text-xs text-gray-400 mt-4">
                Do not refresh or click the back button while the payment is processing.
            </p>
        </div>

    </div>
</section>

{{-- Paytm Checkout JS Library --}}
<script type="application/javascript" src="{{ $checkoutJsUrl }}" crossorigin="anonymous"></script>
<script>
    function invokePaytmCheckout() {
        var config = {
            "root": "",
            "flow": "DEFAULT",
            "data": {
                "orderId": "{{ $orderId }}",
                "token": "{{ $txnToken }}",
                "tokenType": "TXN_TOKEN",
                "amount": "{{ number_format($amount, 2, '.', '') }}"
            },
            "handler": {
                "notifyMerchant": function(eventName, data) {
                    console.log("[Paytm notifyMerchant]", eventName, data);
                    if (eventName === 'APP_CLOSED') {
                        // User dismissed payment window
                    }
                },
                "transactionStatus": function(data) {
                    console.log("[Paytm transactionStatus]", data);
                }
            }
        };

        if (window.Paytm && window.Paytm.CheckoutJS) {
            window.Paytm.CheckoutJS.init(config).then(function onSuccess() {
                window.Paytm.CheckoutJS.invoke();
            }).catch(function onError(error) {
                console.error("Paytm CheckoutJS initialization error:", error);
                alert("Failed to open Paytm checkout window. Please try again.");
            });
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        // Auto invoke if library is loaded, or fallback on button click
        if (window.Paytm && window.Paytm.CheckoutJS) {
            invokePaytmCheckout();
        } else {
            setTimeout(invokePaytmCheckout, 1000);
        }

        var manualBtn = document.getElementById('paytm-manual-btn');
        if (manualBtn) {
            manualBtn.addEventListener('click', function() {
                invokePaytmCheckout();
            });
        }
    });
</script>
@endsection

