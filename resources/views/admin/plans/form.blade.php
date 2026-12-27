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

                <!-- Days-Wise Subscription Pricing -->
                @php
                    $savedDaysPricing = old('days_pricing', isset($plan) ? ($plan->days_pricing ?? []) : []);
                    if (!is_array($savedDaysPricing)) {
                        $savedDaysPricing = [];
                    }
                    $savedDaysPricing = array_values($savedDaysPricing);
                @endphp
                <div class="mt-6 pt-5 border-t border-gray-100">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-3">
                        <div>
                            <h4 class="text-sm font-bold text-gray-800">Days-Wise Subscription Pricing (Optional)</h4>
                            <p class="text-xs text-gray-500">Add custom day-based validity options (e.g., 2 Days, 7 Days, 15 Days). Works alone or alongside Monthly/Yearly pricing.</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-1.5">
                            <button type="button" onclick="addDaysPricingRow(2)" class="px-2.5 py-1.5 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-semibold rounded-lg transition cursor-pointer">
                                + 2 Days
                            </button>
                            <button type="button" onclick="addDaysPricingRow(7)" class="px-2.5 py-1.5 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-semibold rounded-lg transition cursor-pointer">
                                + 7 Days
                            </button>
                            <button type="button" onclick="addDaysPricingRow(15)" class="px-2.5 py-1.5 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-semibold rounded-lg transition cursor-pointer">
                                + 15 Days
                            </button>
                            <button type="button" onclick="addDaysPricingRow()" class="px-3 py-1.5 bg-maroon hover:bg-gold text-white text-xs font-bold rounded-lg transition cursor-pointer">
                                + Add Days Option
                            </button>
                        </div>
                    </div>

                    <div id="daysPricingRows" class="space-y-3">
                        @forelse($savedDaysPricing as $idx => $dayRow)
                            <div class="days-pricing-row grid grid-cols-1 sm:grid-cols-12 gap-3 items-end p-3 bg-gray-50 border border-gray-200 rounded-lg">
                                <div class="sm:col-span-3">
                                    <label class="block text-xs font-medium text-gray-600 mb-1">Duration (Days) *</label>
                                    <input type="number" min="1" max="3650" name="days_pricing[{{ $idx }}][days]" value="{{ $dayRow['days'] ?? '' }}" placeholder="e.g. 7" class="days-input w-full border border-gray-300 rounded-lg p-2 text-sm focus:ring-maroon focus:border-maroon" required>
                                </div>
                                <div class="sm:col-span-4">
                                    <label class="block text-xs font-medium text-gray-600 mb-1">Price (₹) *</label>
                                    <input type="number" step="0.01" min="0" name="days_pricing[{{ $idx }}][price]" value="{{ $dayRow['price'] ?? '' }}" placeholder="e.g. 99" class="price-input w-full border border-gray-300 rounded-lg p-2 text-sm focus:ring-maroon focus:border-maroon" required>
                                </div>
                                <div class="sm:col-span-4">
                                    <label class="block text-xs font-medium text-gray-600 mb-1">Display Label (Optional)</label>
                                    <input type="text" maxlength="100" name="days_pricing[{{ $idx }}][label]" value="{{ $dayRow['label'] ?? '' }}" placeholder="e.g. 7 Days Pass" class="label-input w-full border border-gray-300 rounded-lg p-2 text-sm focus:ring-maroon focus:border-maroon">
                                </div>
                                <div class="sm:col-span-1 flex justify-end">
                                    <button type="button" onclick="removeDaysPricingRow(this)" class="p-2 text-red-600 hover:bg-red-50 rounded-lg transition cursor-pointer" title="Remove">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                    </button>
                                </div>
                            </div>
                        @empty
                        @endforelse
                    </div>

                    <p id="daysPricingEmptyMsg" class="text-xs text-gray-400 italic mt-2 {{ count($savedDaysPricing) > 0 ? 'hidden' : '' }}">
                        No days-wise options added yet. Click "+ 2 Days", "+ 7 Days", or "+ Add Days Option" above to add one.
                    </p>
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

var daysPricingIndex = {{ count($savedDaysPricing ?? []) }};

function updateDaysPricingEmptyState() {
    var rows = document.querySelectorAll('#daysPricingRows .days-pricing-row');
    var emptyMsg = document.getElementById('daysPricingEmptyMsg');
    if (emptyMsg) {
        emptyMsg.classList.toggle('hidden', rows.length > 0);
    }
}

function addDaysPricingRow(presetDays) {
    var container = document.getElementById('daysPricingRows');
    if (!container) return;

    if (presetDays) {
        var existing = Array.from(container.querySelectorAll('.days-input')).find(function(el) {
            return parseInt(el.value, 10) === parseInt(presetDays, 10);
        });
        if (existing) {
            var priceInput = existing.closest('.days-pricing-row').querySelector('.price-input');
            if (priceInput) priceInput.focus();
            return;
        }
    }

    var idx = daysPricingIndex++;
    var daysVal = presetDays ? String(presetDays) : '';
    var labelPlaceholder = presetDays ? (presetDays + ' Days') : 'e.g. 7 Days Pass';

    var row = document.createElement('div');
    row.className = 'days-pricing-row grid grid-cols-1 sm:grid-cols-12 gap-3 items-end p-3 bg-gray-50 border border-gray-200 rounded-lg';
    row.innerHTML =
        '<div class="sm:col-span-3">' +
            '<label class="block text-xs font-medium text-gray-600 mb-1">Duration (Days) *</label>' +
            '<input type="number" min="1" max="3650" name="days_pricing[' + idx + '][days]" value="' + daysVal + '" placeholder="e.g. 7" class="days-input w-full border border-gray-300 rounded-lg p-2 text-sm focus:ring-maroon focus:border-maroon" required>' +
        '</div>' +
        '<div class="sm:col-span-4">' +
            '<label class="block text-xs font-medium text-gray-600 mb-1">Price (₹) *</label>' +
            '<input type="number" step="0.01" min="0" name="days_pricing[' + idx + '][price]" value="" placeholder="e.g. 99" class="price-input w-full border border-gray-300 rounded-lg p-2 text-sm focus:ring-maroon focus:border-maroon" required>' +
        '</div>' +
        '<div class="sm:col-span-4">' +
            '<label class="block text-xs font-medium text-gray-600 mb-1">Display Label (Optional)</label>' +
            '<input type="text" maxlength="100" name="days_pricing[' + idx + '][label]" value="" placeholder="' + labelPlaceholder + '" class="label-input w-full border border-gray-300 rounded-lg p-2 text-sm focus:ring-maroon focus:border-maroon">' +
        '</div>' +
        '<div class="sm:col-span-1 flex justify-end">' +
            '<button type="button" onclick="removeDaysPricingRow(this)" class="p-2 text-red-600 hover:bg-red-50 rounded-lg transition cursor-pointer" title="Remove">' +
                '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>' +
            '</button>' +
        '</div>';

    container.appendChild(row);
    updateDaysPricingEmptyState();

    var focusEl = presetDays ? row.querySelector('.price-input') : row.querySelector('.days-input');
    if (focusEl) focusEl.focus();
}

function removeDaysPricingRow(btn) {
    var row = btn.closest('.days-pricing-row');
    if (row) {
        row.remove();
        updateDaysPricingEmptyState();
    }
}
</script>
@endsection