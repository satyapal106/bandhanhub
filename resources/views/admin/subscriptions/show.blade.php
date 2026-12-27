@extends('layouts.admin')

@section('title', 'Subscription Details: ' . ($subscription->user?->name ?? 'Deleted User'))
@section('page-title', 'Subscription Details')

@section('content')
<div class="mb-6 flex items-center justify-between">
    <a href="{{ route('admin.subscriptions.index') }}" class="text-sm font-semibold text-gray-500 hover:text-maroon flex items-center gap-1">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
        Back to Subscriptions
    </a>
</div>

<div class="grid grid-cols-1 xl:grid-cols-3 gap-6">

    <!-- Left Column: Context -->
    <div class="space-y-6">
        <!-- User Info -->
        <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm text-center relative overflow-hidden">
            @php
                $subUserName = $subscription->user?->name ?? 'Deleted User';
                $subUserPhoto = $subscription->user?->photo_url ?? ('https://ui-avatars.com/api/?name=' . urlencode($subUserName) . '&color=8d1329&background=faf7f2');
            @endphp
            <img src="{{ $subUserPhoto }}" alt="" class="w-20 h-20 rounded-full object-cover mx-auto border-2 border-gray-100 shadow-sm">
            <h2 class="mt-3 text-lg font-bold text-darkgray">
                @if($subscription->user)
                    <a href="{{ route('admin.users.show', $subscription->user_id) }}" class="hover:text-maroon transition-colors">{{ $subUserName }}</a>
                @else
                    <span class="text-gray-400">{{ $subUserName }}</span>
                @endif
            </h2>
            <p class="text-xs text-gray-500">{{ $subscription->user?->email ?? 'N/A' }} • {{ $subscription->user?->phone ?? 'No Phone' }}</p>
            
            <div class="mt-4 pt-4 border-t border-gray-100 grid grid-cols-2 gap-4 text-center">
                <div>
                    <span class="text-xs text-gray-500 block">Total Paid</span>
                    <span class="font-bold text-maroon">₹{{ number_format($history->where('status', 'active')->sum('amount')) }}</span>
                </div>
                <div>
                    <span class="text-xs text-gray-500 block">Total Plans</span>
                    <span class="font-bold text-darkgray">{{ $history->count() }}</span>
                </div>
            </div>
        </div>

        <!-- Admin Actions -->
        <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm">
            <h3 class="font-bold text-darkgray mb-4 border-b border-gray-100 pb-2">Admin Actions</h3>
            
            @if($subscription->status === 'pending')
                <form action="{{ route('admin.subscriptions.activate', $subscription->id) }}" method="POST" onsubmit="return confirm('Activate this subscription manually?');" class="mb-3">
                    @csrf @method('PATCH')
                    <button type="submit" class="w-full bg-green-600 hover:bg-green-700 text-white font-bold py-2 rounded-lg transition-colors flex items-center justify-center gap-2">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        Manually Activate
                    </button>
                </form>
            @endif

            @if($subscription->status === 'active')
                <button onclick="document.getElementById('extendModal').classList.remove('hidden')" class="mb-3 w-full bg-blue-100 hover:bg-blue-200 text-blue-700 font-bold py-2 rounded-lg transition-colors text-sm flex items-center justify-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    Extend Expiry Date
                </button>
                
                <form action="{{ route('admin.subscriptions.cancel', $subscription->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to cancel this active subscription?');">
                    @csrf @method('PATCH')
                    <button type="submit" class="w-full bg-red-100 hover:bg-red-200 text-red-700 font-bold py-2 rounded-lg transition-colors text-sm flex items-center justify-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        Cancel Subscription
                    </button>
                </form>
            @else
                <p class="text-sm text-gray-500">No actions available for {{ $subscription->status }} subscriptions.</p>
            @endif
        </div>
    </div>

    <!-- Right Column: Details -->
    <div class="xl:col-span-2 space-y-6">
        
        <!-- Current Plan Overview -->
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 bg-gray-50 flex items-center justify-between">
                <h3 class="font-bold text-darkgray">Current Record Details</h3>
                <span class="px-3 py-1 bg-gray-200 text-gray-700 text-xs font-bold rounded uppercase">ID: SUB-{{ str_pad($subscription->id, 5, '0', STR_PAD_LEFT) }}</span>
            </div>
            
            <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-y-6 gap-x-8 text-sm">
                <div>
                    <span class="text-gray-500 block text-xs mb-1">Plan Level</span>
                    @php
                        $planColor = $subscription->subscriptionPlan ? $subscription->subscriptionPlan->color : '#444';
                        $planName = $subscription->subscriptionPlan ? $subscription->subscriptionPlan->name : $subscription->plan;
                    @endphp
                    <span class="font-bold text-lg uppercase" style="color: {{ $planColor }}">{{ $planName }}</span>
                </div>
                <div>
                    <span class="text-gray-500 block text-xs mb-1">Current Status</span>
                    @if($subscription->status === 'active')
                        <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-700">Active</span>
                    @elseif($subscription->status === 'expired')
                        <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-red-100 text-red-700">Expired</span>
                    @elseif($subscription->status === 'pending')
                        <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-yellow-100 text-yellow-700">Pending</span>
                    @else
                        <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-gray-100 text-gray-700 capitalize">{{ $subscription->status }}</span>
                    @endif
                </div>
                
                <div>
                    <span class="text-gray-500 block text-xs mb-1">Amount & Cycle</span>
                    <span class="font-semibold text-darkgray">₹{{ number_format($subscription->amount) }} / <span class="capitalize">{{ \App\Models\Plan::formatBillingCycle($subscription->billing_cycle, $subscription->duration_days) }}</span></span>
                </div>
                
                <div>
                    <span class="text-gray-500 block text-xs mb-1">Payment Gateway</span>
                    <span class="font-semibold text-darkgray capitalize">{{ $subscription->payment_gateway ?? 'N/A' }}</span>
                </div>

                <div>
                    <span class="text-gray-500 block text-xs mb-1">Payment Method & Bank</span>
                    <span class="inline-flex items-center gap-1.5 font-bold text-darkgray">
                        @if(str_contains(strtoupper($subscription->payment_method ?? ''), 'UPI'))
                            <span class="text-emerald-700 bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded text-xs">📱 UPI</span>
                        @elseif(str_contains(strtoupper($subscription->payment_method ?? ''), 'CREDIT CARD') || str_contains(strtoupper($subscription->payment_method ?? ''), 'CC'))
                            <span class="text-blue-700 bg-blue-50 border border-blue-200 px-2 py-0.5 rounded text-xs">💳 Credit Card</span>
                        @elseif(str_contains(strtoupper($subscription->payment_method ?? ''), 'DEBIT CARD') || str_contains(strtoupper($subscription->payment_method ?? ''), 'DC'))
                            <span class="text-indigo-700 bg-indigo-50 border border-indigo-200 px-2 py-0.5 rounded text-xs">💳 Debit Card</span>
                        @elseif(str_contains(strtoupper($subscription->payment_method ?? ''), 'NET BANKING') || str_contains(strtoupper($subscription->payment_method ?? ''), 'NB'))
                            <span class="text-purple-700 bg-purple-50 border border-purple-200 px-2 py-0.5 rounded text-xs">🏦 Net Banking</span>
                        @elseif(!empty($subscription->payment_method))
                            <span class="text-gray-700 bg-gray-100 border border-gray-200 px-2 py-0.5 rounded text-xs">{{ $subscription->payment_method }}</span>
                        @else
                            <span class="text-gray-400 font-normal text-xs">Not Recorded</span>
                        @endif
                        @if(!empty($subscription->bank_name))
                            <span class="text-xs text-gray-600 font-medium">({{ $subscription->bank_name }})</span>
                        @endif
                    </span>
                    @if(!empty($subscription->bank_txn_id))
                        <span class="block text-[11px] text-gray-500 font-mono mt-0.5">Bank Ref: {{ $subscription->bank_txn_id }}</span>
                    @endif
                </div>

                <div>
                    <span class="text-gray-500 block text-xs mb-1">Starts At</span>
                    <span class="font-semibold text-darkgray">{{ $subscription->starts_at ? \Carbon\Carbon::parse($subscription->starts_at)->format('M d, Y h:i A') : 'Not Started' }}</span>
                </div>
                
                <div>
                    <span class="text-gray-500 block text-xs mb-1">Expires At</span>
                    <span class="font-bold {{ $subscription->expires_at && \Carbon\Carbon::parse($subscription->expires_at)->isPast() ? 'text-red-600' : 'text-darkgray' }}">{{ $subscription->expires_at ? \Carbon\Carbon::parse($subscription->expires_at)->format('M d, Y h:i A') : 'N/A' }}</span>
                </div>
                
                @if($subscription->gateway_order_id)
                <div class="md:col-span-2">
                    <span class="text-gray-500 block text-xs mb-1">Gateway Order ID</span>
                    <span class="font-mono text-xs bg-gray-50 p-2 rounded block border border-gray-100">{{ $subscription->gateway_order_id }}</span>
                </div>
                @endif
                
                @if($subscription->gateway_payment_id)
                <div class="md:col-span-2">
                    <span class="text-gray-500 block text-xs mb-1">Gateway Payment ID</span>
                    <span class="font-mono text-xs bg-gray-50 p-2 rounded block border border-gray-100">{{ $subscription->gateway_payment_id }}</span>
                </div>
                @endif
            </div>
        </div>
        
        <!-- Subscription History List -->
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 bg-gray-50">
                <h3 class="font-bold text-darkgray">Complete Subscription History</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-sm">
                    <thead>
                        <tr class="bg-gray-50 border-b border-gray-100 text-xs text-gray-500 uppercase">
                            <th class="px-4 py-3 font-semibold">Date</th>
                            <th class="px-4 py-3 font-semibold">Plan</th>
                            <th class="px-4 py-3 font-semibold">Amount</th>
                            <th class="px-4 py-3 font-semibold">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($history as $hist)
                        <tr class="hover:bg-gray-50 transition-colors {{ $hist->id === $subscription->id ? 'bg-maroon/5' : '' }}">
                            <td class="px-4 py-3 text-gray-600">{{ $hist->created_at->format('M d, Y') }}</td>
                            @php
                                $histPlanColor = $hist->subscriptionPlan ? $hist->subscriptionPlan->color : '#444';
                                $histPlanName = $hist->subscriptionPlan ? $hist->subscriptionPlan->name : $hist->plan;
                            @endphp
                            <td class="px-4 py-3 font-bold uppercase" style="color: {{ $histPlanColor }}">
                                {{ $histPlanName }}
                                @if($hist->id === $subscription->id) <span class="ml-1 text-[10px] bg-maroon text-white px-1 rounded">Current View</span> @endif
                            </td>
                            <td class="px-4 py-3 text-darkgray font-semibold">₹{{ number_format($hist->amount) }}</td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-1 rounded text-[10px] font-bold uppercase {{ $hist->status === 'active' ? 'bg-green-100 text-green-700' : ($hist->status === 'expired' ? 'bg-red-100 text-red-700' : 'bg-gray-100 text-gray-700') }}">
                                    {{ $hist->status }}
                                </span>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Extend Modal -->
@if($subscription->status === 'active')
<div id="extendModal" class="fixed inset-0 z-50 bg-black/60 hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-xl shadow-xl max-w-md w-full overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 flex justify-between items-center bg-gray-50">
            <h3 class="font-bold text-darkgray text-lg">Extend Subscription</h3>
            <button onclick="document.getElementById('extendModal').classList.add('hidden')" class="text-gray-400 hover:text-maroon">&times;</button>
        </div>
        <form action="{{ route('admin.subscriptions.extend', $subscription->id) }}" method="POST" class="p-6 space-y-4">
            @csrf @method('PATCH')
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Number of Days to Extend</label>
                <input type="number" name="days" value="30" min="1" required class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-lg text-sm focus:outline-none focus:border-maroon focus:ring-1 focus:ring-maroon">
                <p class="text-xs text-gray-500 mt-2">Current Expiry: <strong>{{ \Carbon\Carbon::parse($subscription->expires_at)->format('M d, Y') }}</strong></p>
            </div>
            <div class="pt-4 border-t border-gray-100 flex justify-end gap-2">
                <button type="button" onclick="document.getElementById('extendModal').classList.add('hidden')" class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg text-sm font-semibold hover:bg-gray-200">Cancel</button>
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg text-sm font-semibold hover:bg-blue-700">Extend Now</button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection
