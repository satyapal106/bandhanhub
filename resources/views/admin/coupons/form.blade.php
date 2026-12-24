@extends('layouts.admin')

@section('title', isset($coupon) ? 'Edit Coupon' : 'Create Coupon')
@section('page-title', isset($coupon) ? 'Edit Coupon: ' . $coupon->code : 'Create New Coupon')

@section('content')
<div class="mb-6">
    <a href="{{ route('admin.coupons.index') }}" class="text-sm font-semibold text-gray-500 hover:text-maroon flex items-center gap-1">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
        Back to Coupons
    </a>
</div>

<form action="{{ isset($coupon) ? route('admin.coupons.update', $coupon->id) : route('admin.coupons.store') }}" method="POST" class="max-w-4xl bg-white p-6 rounded-xl border border-gray-200 shadow-sm space-y-6">
    @csrf
    @if(isset($coupon))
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

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Coupon Code *</label>
            <input type="text" name="code" value="{{ old('code', $coupon->code ?? '') }}" class="w-full border border-gray-300 rounded-lg p-2.5 text-sm font-mono uppercase focus:ring-maroon focus:border-maroon" required placeholder="SUMMER50">
            <p class="text-xs text-gray-400 mt-1">Users will enter this code at checkout.</p>
        </div>
        
        <div class="flex gap-4">
            <div class="flex-1">
                <label class="block text-sm font-medium text-gray-700 mb-1">Discount Type *</label>
                <select name="type" class="w-full border border-gray-300 rounded-lg p-2.5 text-sm focus:ring-maroon focus:border-maroon">
                    <option value="percentage" {{ old('type', $coupon->type ?? '') == 'percentage' ? 'selected' : '' }}>Percentage (%)</option>
                    <option value="flat" {{ old('type', $coupon->type ?? '') == 'flat' ? 'selected' : '' }}>Flat Amount (₹)</option>
                </select>
            </div>
            <div class="flex-1">
                <label class="block text-sm font-medium text-gray-700 mb-1">Discount Value *</label>
                <input type="number" step="0.01" name="discount" value="{{ old('discount', $coupon->discount ?? '') }}" class="w-full border border-gray-300 rounded-lg p-2.5 text-sm focus:ring-maroon focus:border-maroon" required>
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Minimum Order Amount (₹)</label>
            <input type="number" step="0.01" name="minimum_order_amount" value="{{ old('minimum_order_amount', $coupon->minimum_order_amount ?? '0') }}" class="w-full border border-gray-300 rounded-lg p-2.5 text-sm focus:ring-maroon focus:border-maroon">
            <p class="text-xs text-gray-400 mt-1">Leave 0 for no minimum.</p>
        </div>
        
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Maximum Discount Amount (₹)</label>
            <input type="number" step="0.01" name="maximum_discount" value="{{ old('maximum_discount', $coupon->maximum_discount ?? '') }}" class="w-full border border-gray-300 rounded-lg p-2.5 text-sm focus:ring-maroon focus:border-maroon">
            <p class="text-xs text-gray-400 mt-1">Useful for percentage discounts (e.g. max ₹500 off).</p>
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Starts At</label>
            <input type="datetime-local" name="starts_at" value="{{ old('starts_at', isset($coupon) && $coupon->starts_at ? $coupon->starts_at->format('Y-m-d\TH:i') : '') }}" class="w-full border border-gray-300 rounded-lg p-2.5 text-sm focus:ring-maroon focus:border-maroon">
        </div>
        
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Expires At</label>
            <input type="datetime-local" name="expires_at" value="{{ old('expires_at', isset($coupon) && $coupon->expires_at ? $coupon->expires_at->format('Y-m-d\TH:i') : '') }}" class="w-full border border-gray-300 rounded-lg p-2.5 text-sm focus:ring-maroon focus:border-maroon">
        </div>
        
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Usage Limit per User</label>
            <input type="number" name="per_user_limit" value="{{ old('per_user_limit', $coupon->per_user_limit ?? '1') }}" class="w-full border border-gray-300 rounded-lg p-2.5 text-sm focus:ring-maroon focus:border-maroon" required>
        </div>
        
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Total Usage Limit</label>
            <input type="number" name="total_usage_limit" value="{{ old('total_usage_limit', $coupon->total_usage_limit ?? '') }}" class="w-full border border-gray-300 rounded-lg p-2.5 text-sm focus:ring-maroon focus:border-maroon">
            <p class="text-xs text-gray-400 mt-1">Leave empty for unlimited total usage.</p>
        </div>
    </div>
    
    <div class="border-t border-gray-100 pt-6">
        <label class="block text-sm font-medium text-gray-700 mb-2">Applicable Plans</label>
        <p class="text-xs text-gray-500 mb-3">Select which plans this coupon can be applied to. Leave all unchecked to apply to all plans.</p>
        
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
            @php
                $applicablePlans = old('applicable_plans', isset($coupon) ? ($coupon->applicable_plans ?? []) : []);
            @endphp
            @foreach($plans as $plan)
                <label class="inline-flex items-center gap-2 p-3 border border-gray-200 rounded-lg cursor-pointer hover:bg-gray-50">
                    <input type="checkbox" name="applicable_plans[]" value="{{ $plan->id }}" class="text-maroon focus:ring-maroon rounded" {{ in_array($plan->id, $applicablePlans) ? 'checked' : '' }}>
                    <span class="text-sm font-medium" style="color: {{ $plan->color }}">{{ $plan->name }}</span>
                </label>
            @endforeach
        </div>
    </div>

    <div class="border-t border-gray-100 pt-6 flex flex-col sm:flex-row gap-6">
        <label class="relative inline-flex items-center cursor-pointer">
            <input type="hidden" name="first_purchase_only" value="0">
            <input type="checkbox" name="first_purchase_only" value="1" class="sr-only peer" {{ old('first_purchase_only', $coupon->first_purchase_only ?? false) ? 'checked' : '' }}>
            <div class="relative w-9 h-5 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-blue-600"></div>
            <span class="ml-3 text-sm font-medium text-gray-700">First Purchase Only</span>
        </label>
        
        <label class="relative inline-flex items-center cursor-pointer">
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" name="is_active" value="1" class="sr-only peer" {{ old('is_active', $coupon->is_active ?? true) ? 'checked' : '' }}>
            <div class="relative w-9 h-5 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-green-500"></div>
            <span class="ml-3 text-sm font-medium text-gray-700">Is Active</span>
        </label>
    </div>

    <div class="pt-6 border-t border-gray-100 flex justify-end gap-3">
        <a href="{{ route('admin.coupons.index') }}" class="px-6 py-2 border border-gray-300 text-gray-700 font-semibold rounded-lg hover:bg-gray-50 transition">Cancel</a>
        <button type="submit" class="px-6 py-2 bg-maroon text-white font-bold rounded-lg hover:bg-gold transition shadow-sm">
            {{ isset($coupon) ? 'Update Coupon' : 'Create Coupon' }}
        </button>
    </div>
</form>
@endsection
