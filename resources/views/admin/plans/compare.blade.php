@extends('layouts.admin')

@section('title', 'Compare Plans')
@section('page-title', 'Plan Comparison')

@section('content')
<div class="mb-6 flex justify-between items-center">
    <div>
        <a href="{{ route('admin.plans.index') }}" class="text-sm font-semibold text-gray-500 hover:text-maroon flex items-center gap-1">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            Back to Plans
        </a>
    </div>
    <a href="{{ route('admin.plans.create') }}" class="px-4 py-2 bg-maroon text-white text-sm font-semibold rounded-lg shadow-sm hover:bg-gold transition">
        Create Plan
    </a>
</div>

<div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead>
                <tr class="bg-gray-50 border-b border-gray-200">
                    <th class="p-4 font-bold text-gray-700 w-1/4">Features</th>
                    @foreach($plans as $plan)
                        <th class="p-4 text-center border-l border-gray-200 min-w-[150px]">
                            @php $primary = $plan->getPrimaryDisplayPrice(); @endphp
                            <div class="font-bold text-lg mb-1" style="color: {{ $plan->color }}">{{ $plan->name }}</div>
                            <div class="text-xs text-gray-500 mb-2">
                                {{ $plan->isFreePlan() ? 'Free' : '₹' . number_format($primary['amount'], 0) . '/' . $primary['period'] }}
                            </div>
                            <a href="{{ route('admin.plans.edit', $plan->id) }}" class="text-xs text-maroon hover:underline">Edit</a>
                        </th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @php
                    $featuresMap = [
                        'view_contact' => 'Contact Views',
                        'send_interest' => 'Interests',
                        'chat' => 'Live Chat',
                        'whatsapp' => 'WhatsApp Contact',
                        'hide_details' => 'Hide Details',
                        'profile_boost' => 'Profile Boost',
                        'featured_profile' => 'Featured Profile',
                        'trusted_badge' => 'Trusted Badge',
                        'priority_search' => 'Priority Search',
                        'premium_badge' => 'Premium Badge'
                    ];
                @endphp

                @foreach($featuresMap as $key => $label)
                    <tr class="hover:bg-gray-50/50">
                        <td class="p-4 font-medium text-gray-700 bg-gray-50/30">{{ $label }}</td>
                        @foreach($plans as $plan)
                            @php
                                $f = $plan->features[$key] ?? ['enabled' => false, 'limit' => 0, 'unlimited' => false];
                                $isEnabled = is_array($f) ? ($f['enabled'] ?? false) : $f;
                                $limit = is_array($f) ? ($f['limit'] ?? 0) : 0;
                                $isUnlimited = is_array($f) ? ($f['unlimited'] ?? false) : false;
                            @endphp
                            <td class="p-4 text-center border-l border-gray-100">
                                @if($isEnabled)
                                    @if($isUnlimited)
                                        <span class="inline-flex items-center gap-1 text-green-600 font-semibold bg-green-50 px-2 py-1 rounded">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                            Unlimited
                                        </span>
                                    @elseif($limit > 0)
                                        <span class="inline-flex items-center gap-1 text-blue-600 font-semibold bg-blue-50 px-2 py-1 rounded">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                            {{ $limit }}
                                        </span>
                                    @else
                                        <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-green-100 text-green-600">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                        </span>
                                    @endif
                                @else
                                    <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-gray-100 text-gray-400">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                    </span>
                                @endif
                            </td>
                        @endforeach
                    </tr>
                @endforeach
                
                <!-- Additional Info Row -->
                <tr class="bg-gray-50 border-t border-gray-200">
                    <td class="p-4 font-bold text-gray-700">Status</td>
                    @foreach($plans as $plan)
                        <td class="p-4 text-center border-l border-gray-200">
                            @if($plan->is_active)
                                <span class="text-xs font-semibold px-2 py-1 bg-green-100 text-green-700 rounded-full">Active</span>
                            @else
                                <span class="text-xs font-semibold px-2 py-1 bg-red-100 text-red-700 rounded-full">Inactive</span>
                            @endif
                        </td>
                    @endforeach
                </tr>
            </tbody>
        </table>
    </div>
</div>
@endsection
