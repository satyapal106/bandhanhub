@extends('layouts.admin')

@section('title', 'Membership Plans')
@section('page-title', 'Plans & Pricing')

@section('content')
<div class="mb-6 flex justify-between items-center">
    <div>
        <p class="text-sm text-gray-500">Manage subscription plans, pricing, and their included features.</p>
    </div>
    <div class="flex gap-3">
        <a href="{{ route('admin.plans.compare') }}" class="px-4 py-2 bg-white border border-gray-200 text-gray-700 text-sm font-semibold rounded-lg shadow-sm hover:bg-gray-50 transition">
            Compare Features
        </a>
        <a href="{{ route('admin.plans.create') }}" class="px-4 py-2 bg-maroon text-white text-sm font-semibold rounded-lg shadow-sm hover:bg-gold transition flex items-center gap-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Add New Plan
        </a>
    </div>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
    @forelse($plans as $plan)
        @php
            $themeColor = $plan->color ?: '#8d1329';
            $isFree = $plan->isFreePlan();
            $primaryPrice = $plan->getPrimaryDisplayPrice();
            $daysOptions = $plan->getDaysOptions();
        @endphp
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden flex flex-col relative transition-all hover:shadow-md {{ !$plan->is_active ? 'opacity-75' : '' }}">
            @if($plan->is_recommended)
                <div class="absolute top-0 inset-x-0 bg-gold text-white text-[10px] font-bold uppercase tracking-wider text-center py-1 z-10 shadow-2xs">
                    ★ Recommended Plan
                </div>
            @elseif($plan->is_popular || $plan->badge)
                <div class="absolute top-0 right-0 bg-blue-600 text-white text-[10px] font-bold px-2.5 py-1 rounded-bl-lg uppercase z-10 shadow-2xs">
                    {{ $plan->badge ?: 'Popular' }}
                </div>
            @endif
            
            <div class="p-6 pt-9 border-b border-gray-100 text-center relative bg-gradient-to-b from-gray-50/50 to-white">
                <div class="flex justify-between items-start absolute top-3 left-3 right-3 z-10">
                    <div class="flex items-center gap-2">
                        <label class="relative inline-flex items-center cursor-pointer" title="Toggle Active Status (Internal & Renewal)">
                            <input type="checkbox" onchange="toggleStatus({{ $plan->id }}, this.checked)" class="sr-only peer" {{ $plan->is_active ? 'checked' : '' }}>
                            <div class="w-8 h-4 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-3 after:w-3 after:transition-all peer-checked:bg-green-500"></div>
                        </label>
                        <label class="relative inline-flex items-center cursor-pointer" title="Toggle Frontend Visibility (Catalog)">
                            <input type="checkbox" onchange="toggleVisible({{ $plan->id }}, this.checked)" class="sr-only peer" {{ $plan->is_visible ? 'checked' : '' }}>
                            <div class="w-8 h-4 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-3 after:w-3 after:transition-all peer-checked:bg-blue-500"></div>
                        </label>
                    </div>
                    <div class="relative group">
                        <button class="text-gray-400 hover:text-gray-600 p-1">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20"><path d="M10 6a2 2 0 110-4 2 2 0 010 4zM10 12a2 2 0 110-4 2 2 0 010 4zM10 18a2 2 0 110-4 2 2 0 010 4z"/></svg>
                        </button>
                        <div class="absolute right-0 pt-1 w-40 z-20 hidden group-hover:block">
                            <div class="bg-white rounded-lg shadow-xl py-1 border border-gray-100 text-left divide-y divide-gray-100">
                                <a href="{{ route('admin.plans.edit', $plan->id) }}" class="block px-4 py-2 text-xs font-medium text-gray-700 hover:bg-gray-50">Edit Plan</a>
                                <form action="{{ route('admin.plans.duplicate', $plan->id) }}" method="POST" onsubmit="return confirm('Create a new version (e.g. V2) of this plan?');">
                                    @csrf
                                    <button type="submit" class="w-full text-left px-4 py-2 text-xs font-semibold text-maroon hover:bg-red-50">Duplicate (New Version)</button>
                                </form>
                                @if($plan->slug !== 'free')
                                    <form action="{{ route('admin.plans.destroy', $plan->id) }}" method="POST" onsubmit="return confirm('Archive this plan? Active subscribers will continue uninterrupted.');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="w-full text-left px-4 py-2 text-xs font-semibold text-red-600 hover:bg-red-50">Archive Plan</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                <div class="w-12 h-12 mx-auto rounded-full flex items-center justify-center mb-3 shadow-2xs" style="background-color: {{ $themeColor }}15">
                    @if($plan->icon)
                        <i class="{{ $plan->icon }} text-xl" style="color: {{ $themeColor }}"></i>
                    @else
                        <span class="text-xl font-bold" style="color: {{ $themeColor }}">{{ substr($plan->name, 0, 1) }}</span>
                    @endif
                </div>

                <h3 class="text-xl font-extrabold text-gray-900 flex items-center justify-center gap-1.5" style="color: {{ $themeColor }}">
                    {{ $plan->name }}
                </h3>

                <div class="mt-1 flex items-center justify-center gap-1.5 flex-wrap">
                    <span class="px-2 py-0.5 bg-gray-100 text-gray-700 text-[10px] font-mono font-bold rounded-full uppercase border border-gray-200">
                        {{ strtoupper($plan->plan_family ?? $plan->slug) }} • {{ $plan->version ?? 'V1' }}
                    </span>
                    <span class="px-2 py-0.5 bg-emerald-50 text-emerald-700 text-[10px] font-bold rounded-full border border-emerald-200">
                        {{ $plan->active_subscribers_count ?? 0 }} Active Member(s)
                    </span>
                </div>

                <p class="text-xs text-gray-500 mt-2 h-8 overflow-hidden leading-snug">{{ $plan->short_description ?: 'Custom subscription plan for members.' }}</p>
                
                <div class="mt-4">
                    @if($isFree)
                        <span class="text-3xl font-extrabold text-gray-900">Free</span>
                        <span class="text-xs text-gray-500 font-medium block">Basic Plan</span>
                    @else
                        <span class="text-3xl font-extrabold text-gray-900">₹{{ number_format($primaryPrice['amount'], 0) }}</span>
                        <span class="text-xs text-gray-500 font-medium">/ {{ $primaryPrice['period'] }}</span>
                    @endif
                </div>

                <!-- Secondary Pricing Tiers -->
                @if(!$isFree && ($plan->quarterly_price > 0 || $plan->half_yearly_price > 0 || $plan->yearly_price > 0 || $plan->lifetime_price > 0 || count($daysOptions) > 0))
                    <div class="mt-2 text-[11px] text-gray-500 font-medium space-y-0.5">
                        @if(count($daysOptions) > 0)
                            <div class="flex flex-wrap justify-center gap-1 mb-1">
                                @foreach($daysOptions as $dOpt)
                                    <span class="px-2 py-0.5 bg-amber-50 text-amber-800 border border-amber-200 rounded-full text-[10px] font-bold">
                                        {{ $dOpt['label'] }}: ₹{{ number_format($dOpt['price'], 0) }}
                                    </span>
                                @endforeach
                            </div>
                        @endif
                        @if($plan->quarterly_price > 0)
                            <div>Quarterly: <span class="font-bold text-gray-800">₹{{ number_format($plan->quarterly_price, 0) }}</span></div>
                        @endif
                        @if($plan->half_yearly_price > 0)
                            <div>Half-Yearly: <span class="font-bold text-gray-800">₹{{ number_format($plan->half_yearly_price, 0) }}</span></div>
                        @endif
                        @if($plan->yearly_price > 0)
                            <div>Yearly: <span class="font-bold text-emerald-600">₹{{ number_format($plan->yearly_price, 0) }}</span></div>
                        @endif
                        @if($plan->lifetime_price > 0)
                            <div>Lifetime: <span class="font-bold text-purple-600">₹{{ number_format($plan->lifetime_price, 0) }}</span></div>
                        @endif
                    </div>
                @endif
            </div>

            <div class="p-6 flex-1 flex flex-col justify-between">
                <div class="space-y-2 mb-6 flex-1">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400 mb-2">Features Matrix</p>
                    @php
                        $featuresMap = [
                            'view_contact'     => 'View Contact Numbers',
                            'send_interest'    => 'Send Interests',
                            'chat'             => 'Live Chat',
                            'whatsapp'         => 'WhatsApp Contact',
                            'hide_details'     => 'Hide Contact Details',
                            'profile_boost'    => 'Profile Boost',
                            'featured_profile' => 'Featured Badge',
                            'trusted_badge'    => 'Trusted Badge',
                            'priority_search'  => 'Priority Search',
                            'premium_badge'    => 'Premium Badge'
                        ];
                        $features = $plan->features ?? [];
                    @endphp
                    @foreach($featuresMap as $key => $label)
                        @php 
                            $f = $features[$key] ?? ['enabled' => false, 'limit' => 0, 'unlimited' => false];
                            $isEnabled = is_array($f) ? ($f['enabled'] ?? false) : (bool)$f;
                            $limit = is_array($f) ? ($f['limit'] ?? 0) : 0;
                            $isUnlimited = is_array($f) ? ($f['unlimited'] ?? false) : false;
                        @endphp
                        <div class="flex items-center justify-between text-xs py-1 border-b border-gray-50 last:border-0">
                            <span class="{{ $isEnabled ? 'text-gray-800 font-medium' : 'text-gray-400 line-through' }}">
                                {{ $label }}
                            </span>
                            @if($isEnabled)
                                <span class="text-[10px] font-extrabold px-2 py-0.5 rounded-full {{ $isUnlimited ? 'bg-emerald-100 text-emerald-800' : 'bg-blue-100 text-blue-800' }}">
                                    @if($isUnlimited) Unlimited
                                    @elseif($limit > 0) {{ $limit }}
                                    @else Enabled
                                    @endif
                                </span>
                            @else
                                <span class="text-[10px] font-bold text-gray-300">✕</span>
                            @endif
                        </div>
                    @endforeach
                </div>

                <a href="{{ route('admin.plans.edit', $plan->id) }}" class="w-full block text-center px-4 py-2 border border-maroon text-maroon text-xs font-bold rounded-lg hover:bg-maroon hover:text-white transition shadow-2xs">
                    Edit & Manage Plan
                </a>
            </div>
        </div>
    @empty
        <div class="col-span-full bg-white p-12 text-center rounded-xl shadow-sm border border-gray-200">
            <svg class="w-12 h-12 text-gray-300 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 002-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
            <h3 class="text-lg font-bold text-gray-800">No Plans Found</h3>
            <p class="text-gray-500 mt-2 mb-4 text-sm">You haven't created any membership plans yet.</p>
            <a href="{{ route('admin.plans.create') }}" class="px-6 py-2 bg-maroon text-white text-sm font-semibold rounded-lg shadow-sm hover:bg-gold transition inline-flex items-center gap-2">
                Create First Plan
            </a>
        </div>
    @endforelse
</div>
@endsection

@section('scripts')
<script>
    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        }
    });

    function toggleStatus(planId, isChecked) {
        $.ajax({
            url: `/admin/plans/${planId}/toggle`,
            type: 'PATCH',
            data: { is_active: isChecked ? 1 : 0 },
            success: function(res) {
                const Toast = Swal.mixin({
                    toast: true,
                    position: 'top-end',
                    showConfirmButton: false,
                    timer: 4000,
                    timerProgressBar: true,
                });
                Toast.fire({ icon: 'success', title: res.success });
            },
            error: function() {
                alert('An error occurred while updating status.');
                location.reload();
            }
        });
    }

    function toggleVisible(planId, isChecked) {
        $.ajax({
            url: `/admin/plans/${planId}/toggle-visible`,
            type: 'PATCH',
            data: { is_visible: isChecked ? 1 : 0 },
            success: function(res) {
                const Toast = Swal.mixin({
                    toast: true,
                    position: 'top-end',
                    showConfirmButton: false,
                    timer: 4000,
                    timerProgressBar: true,
                });
                Toast.fire({ icon: 'success', title: res.success });
            },
            error: function() {
                alert('An error occurred while updating visibility.');
                location.reload();
            }
        });
    }
</script>
@endsection
