@extends('layouts.admin')

@section('title', isset($plan) ? 'Edit Plan' : 'Create Plan')
@section('page-title', isset($plan) ? 'Edit: ' . $plan->name : 'Create New Plan')

@section('content')
<div class="mb-6">
    <a href="{{ route('admin.plans.index') }}" class="text-sm font-semibold text-gray-500 hover:text-maroon flex items-center gap-1">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
        Back to Plans
    </a>
</div>

<form action="{{ isset($plan) ? route('admin.plans.update', $plan->id) : route('admin.plans.store') }}" method="POST" class="space-y-6">
    @csrf
    @if(isset($plan))
        @method('PUT')
    @endif

    @if ($errors->any())
        <div class="bg-red-50 border border-red-200 text-red-600 px-4 py-3 rounded-lg mb-6">
            <ul class="list-disc pl-5 text-sm">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Left Column: Basic Details & Pricing -->
        <div class="lg:col-span-2 space-y-6">
            
            <!-- Basic Details -->
            <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm">
                <div class="flex items-center justify-between mb-4 border-b border-gray-100 pb-3">
                    <h3 class="text-lg font-bold text-gray-800">Basic Information</h3>
                    @if(isset($plan))
                        <div class="flex items-center gap-2">
                            <span class="px-2.5 py-1 bg-gray-100 text-gray-700 font-mono text-xs font-bold rounded-md border border-gray-200" title="Immutable Plan Family">
                                Family: {{ $plan->plan_family ?? $plan->slug }}
                            </span>
                            <span class="px-2.5 py-1 bg-maroon text-white font-mono text-xs font-bold rounded-md shadow-xs" title="System Generated Version">
                                {{ $plan->version ?? 'V1' }}
                            </span>
                        </div>
                    @endif
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Plan Name *</label>
                        <input type="text" name="name" value="{{ old('name', $plan->name ?? '') }}" class="w-full border border-gray-300 rounded-lg p-2.5 text-sm focus:ring-maroon focus:border-maroon" required>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Short Description</label>
                        <input type="text" name="short_description" value="{{ old('short_description', $plan->short_description ?? '') }}" class="w-full border border-gray-300 rounded-lg p-2.5 text-sm focus:ring-maroon focus:border-maroon">
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Full Description</label>
                        <textarea name="description" rows="3" class="w-full border border-gray-300 rounded-lg p-2.5 text-sm focus:ring-maroon focus:border-maroon">{{ old('description', $plan->description ?? '') }}</textarea>
                    </div>
                </div>
            </div>

            <!-- Pricing Details -->
            <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm">
                <h3 class="text-lg font-bold text-gray-800 mb-4 border-b border-gray-100 pb-3">Pricing Configuration</h3>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Monthly Price (₹)</label>
                        <input type="number" step="0.01" name="monthly_price" value="{{ old('monthly_price', $plan->monthly_price ?? '') }}" class="w-full border border-gray-300 rounded-lg p-2.5 text-sm focus:ring-maroon focus:border-maroon">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Quarterly Price (₹)</label>
                        <input type="number" step="0.01" name="quarterly_price" value="{{ old('quarterly_price', $plan->quarterly_price ?? '') }}" class="w-full border border-gray-300 rounded-lg p-2.5 text-sm focus:ring-maroon focus:border-maroon">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Half-Yearly Price (₹)</label>
                        <input type="number" step="0.01" name="half_yearly_price" value="{{ old('half_yearly_price', $plan->half_yearly_price ?? '') }}" class="w-full border border-gray-300 rounded-lg p-2.5 text-sm focus:ring-maroon focus:border-maroon">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Yearly Price (₹)</label>
                        <input type="number" step="0.01" name="yearly_price" value="{{ old('yearly_price', $plan->yearly_price ?? '') }}" class="w-full border border-gray-300 rounded-lg p-2.5 text-sm focus:ring-maroon focus:border-maroon">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Lifetime Price (₹)</label>
                        <input type="number" step="0.01" name="lifetime_price" value="{{ old('lifetime_price', $plan->lifetime_price ?? '') }}" class="w-full border border-gray-300 rounded-lg p-2.5 text-sm focus:ring-maroon focus:border-maroon">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Joining Fee (₹)</label>
                        <input type="number" step="0.01" name="joining_fee" value="{{ old('joining_fee', $plan->joining_fee ?? '0') }}" class="w-full border border-gray-300 rounded-lg p-2.5 text-sm focus:ring-maroon focus:border-maroon">
                    </div>
                </div>
            </div>

            <!-- Features Config -->
            <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm">
                <h3 class="text-lg font-bold text-gray-800 mb-4 border-b border-gray-100 pb-3">Feature Limits</h3>
                
                @php
                    $featuresMap = [
                        'view_contact' => 'View Contact Numbers',
                        'send_interest' => 'Send Interests',
                        'chat' => 'Live Chat',
                        'whatsapp' => 'WhatsApp Contact',
                        'hide_details' => 'Hide Contact Details',
                        'profile_boost' => 'Profile Boost',
                        'featured_profile' => 'Featured Profile Badge',
                        'trusted_badge' => 'Trusted Badge',
                        'priority_search' => 'Priority in Search Results',
                        'premium_badge' => 'Premium Badge Display'
                    ];
                    $savedFeatures = old('features', isset($plan) ? $plan->features : []) ?? [];
                    if (!is_array($savedFeatures)) $savedFeatures = [];
                @endphp

                <div class="space-y-4">
                    @foreach($featuresMap as $key => $label)
                        @php
                            $f = $savedFeatures[$key] ?? ['enabled' => false, 'limit' => 0, 'unlimited' => false];
                            $enabled = is_array($f) ? ($f['enabled'] ?? false) : $f;
                            $limit = is_array($f) ? ($f['limit'] ?? 0) : 0;
                            $unlimited = is_array($f) ? ($f['unlimited'] ?? false) : false;
                        @endphp
                        <div class="feature-row flex items-center justify-between p-3 bg-gray-50 border border-gray-100 rounded-lg" data-feature="{{ $key }}">
                            <div class="flex items-center gap-3">
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input type="checkbox" name="features[{{ $key }}][enabled]" value="1" class="sr-only peer feature-toggle" {{ $enabled ? 'checked' : '' }}>
                                    <div class="relative w-9 h-5 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-maroon"></div>
                                </label>
                                <span class="text-sm font-semibold text-gray-700">{{ $label }}</span>
                            </div>
                            
                            <div class="flex items-center gap-3 feature-settings {{ $enabled ? '' : 'opacity-40 pointer-events-none' }}">
                                <div class="flex items-center gap-2">
                                    <input type="number" name="features[{{ $key }}][limit]" value="{{ $limit }}" class="w-20 border border-gray-300 rounded p-1 text-xs focus:ring-maroon feature-limit" placeholder="Limit" {{ $unlimited ? 'disabled' : '' }}>
                                </div>
                                <label class="inline-flex items-center gap-1 text-xs">
                                    <input type="checkbox" name="features[{{ $key }}][unlimited]" value="1" class="rounded text-maroon focus:ring-maroon feature-unlimited" {{ $unlimited ? 'checked' : '' }}>
                                    Unlimited
                                </label>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
            
        </div>

        <!-- Right Column: Settings & UI -->
        <div class="lg:col-span-1 space-y-6">
            
            <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm">
                <h3 class="text-lg font-bold text-gray-800 mb-4 border-b border-gray-100 pb-3">Settings</h3>
                
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Sort Order</label>
                        <input type="number" name="sort_order" value="{{ old('sort_order', $plan->sort_order ?? 0) }}" class="w-full border border-gray-300 rounded-lg p-2.5 text-sm focus:ring-maroon focus:border-maroon" required>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Trial Days</label>
                        <input type="number" name="trial_days" value="{{ old('trial_days', $plan->trial_days ?? 0) }}" class="w-full border border-gray-300 rounded-lg p-2.5 text-sm focus:ring-maroon focus:border-maroon" required>
                    </div>
                    
                    <div class="pt-2">
                        <label class="relative inline-flex items-center cursor-pointer mb-3">
                            <input type="checkbox" name="is_recommended" value="1" class="sr-only peer" {{ old('is_recommended', $plan->is_recommended ?? false) ? 'checked' : '' }}>
                            <div class="relative w-9 h-5 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-gold"></div>
                            <span class="ml-3 text-sm font-medium text-gray-700">Mark as Recommended</span>
                        </label>
                    </div>
                    <div>
                        <label class="relative inline-flex items-center cursor-pointer mb-3">
                            <input type="checkbox" name="is_popular" value="1" class="sr-only peer" {{ old('is_popular', $plan->is_popular ?? false) ? 'checked' : '' }}>
                            <div class="relative w-9 h-5 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-blue-600"></div>
                            <span class="ml-3 text-sm font-medium text-gray-700">Mark as Popular</span>
                        </label>
                    </div>
                    <div>
                        <label class="relative inline-flex items-center cursor-pointer mb-3">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" name="is_active" value="1" class="sr-only peer" {{ old('is_active', $plan->is_active ?? true) ? 'checked' : '' }}>
                            <div class="relative w-9 h-5 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-green-500"></div>
                            <span class="ml-3 text-sm font-medium text-gray-700">Is Active? (Internal & Renewals)</span>
                        </label>
                    </div>
                    <div>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="hidden" name="is_visible" value="0">
                            <input type="checkbox" name="is_visible" value="1" class="sr-only peer" {{ old('is_visible', $plan->is_visible ?? true) ? 'checked' : '' }}>
                            <div class="relative w-9 h-5 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-blue-500"></div>
                            <span class="ml-3 text-sm font-medium text-gray-700">Is Visible? (Frontend Catalog)</span>
                        </label>
                    </div>
                </div>
            </div>

            <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm">
                <h3 class="text-lg font-bold text-gray-800 mb-4 border-b border-gray-100 pb-3">Appearance</h3>
                
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Color Theme (Hex)</label>
                        <div class="flex items-center gap-2">
                            <input type="color" id="colorPicker" value="{{ old('color', $plan->color ?? '#8d1329') }}" class="h-9 w-9 rounded cursor-pointer border border-gray-300">
                            <input type="text" name="color" id="colorInput" value="{{ old('color', $plan->color ?? '#8d1329') }}" class="w-full border border-gray-300 rounded-lg p-2 text-sm focus:ring-maroon" placeholder="#8d1329">
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Icon Class (FontAwesome)</label>
                        <input type="text" name="icon" value="{{ old('icon', $plan->icon ?? 'fas fa-star') }}" class="w-full border border-gray-300 rounded-lg p-2.5 text-sm focus:ring-maroon" placeholder="fas fa-crown">
                    </div>
                </div>
            </div>

            <button type="submit" class="w-full py-3 bg-maroon text-white font-bold rounded-xl hover:bg-gold transition shadow-md">
                {{ isset($plan) ? 'Update Plan' : 'Save New Plan' }}
            </button>
            
        </div>
    </div>
</form>
@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Feature toggle functionality
    document.querySelectorAll('.feature-toggle').forEach(function(toggle) {
        toggle.addEventListener('change', function() {
            var featureRow = this.closest('.feature-row');
            var featureSettings = featureRow.querySelector('.feature-settings');
            var limitInput = featureRow.querySelector('.feature-limit');
            
            if (this.checked) {
                featureSettings.classList.remove('opacity-40', 'pointer-events-none');
                limitInput.disabled = false;
            } else {
                featureSettings.classList.add('opacity-40', 'pointer-events-none');
                limitInput.disabled = true;
            }
        });
    });
    
    // Unlimited checkbox functionality
    document.querySelectorAll('.feature-unlimited').forEach(function(unlimitedCheck) {
        unlimitedCheck.addEventListener('change', function() {
            var featureRow = this.closest('.feature-row');
            var limitInput = featureRow.querySelector('.feature-limit');
            
            if (this.checked) {
                limitInput.disabled = true;
                limitInput.value = '';
            } else {
                limitInput.disabled = false;
            }
        });
    });
    
    // Color picker sync
    var colorPicker = document.getElementById('colorPicker');
    var colorInput = document.getElementById('colorInput');
    
    if (colorPicker && colorInput) {
        colorPicker.addEventListener('input', function(e) {
            colorInput.value = e.target.value;
        });
        
        colorInput.addEventListener('input', function(e) {
            colorPicker.value = e.target.value;
        });
    }
});
</script>
@endsection