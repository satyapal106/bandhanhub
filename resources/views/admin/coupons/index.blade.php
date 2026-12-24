@extends('layouts.admin')

@section('title', 'Discount Coupons')
@section('page-title', 'Discount Coupons')

@section('content')
<div class="mb-6 flex justify-between items-center">
    <div>
        <p class="text-sm text-gray-500">Manage promotional codes and discounts for subscription plans.</p>
    </div>
    <a href="{{ route('admin.coupons.create') }}" class="px-4 py-2 bg-maroon text-white text-sm font-semibold rounded-lg shadow-sm hover:bg-gold transition flex items-center gap-2">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
        Create Coupon
    </a>
</div>

<div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-gray-50 border-b border-gray-200 text-gray-700">
                <tr>
                    <th class="p-4 font-semibold">Code</th>
                    <th class="p-4 font-semibold">Discount</th>
                    <th class="p-4 font-semibold">Usage / Limit</th>
                    <th class="p-4 font-semibold">Validity</th>
                    <th class="p-4 font-semibold text-center">Status</th>
                    <th class="p-4 font-semibold text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($coupons as $coupon)
                    <tr class="hover:bg-gray-50 {{ !$coupon->is_active ? 'opacity-75' : '' }}">
                        <td class="p-4">
                            <span class="font-mono font-bold text-maroon bg-red-50 px-2 py-1 rounded border border-red-100">{{ $coupon->code }}</span>
                            @if($coupon->first_purchase_only)
                                <div class="text-[10px] text-gray-500 mt-1 uppercase tracking-wider">First Purchase Only</div>
                            @endif
                        </td>
                        <td class="p-4 font-medium">
                            @if($coupon->type === 'percentage')
                                {{ rtrim(rtrim($coupon->discount, '0'), '.') }}% OFF
                                @if($coupon->maximum_discount)
                                    <div class="text-xs text-gray-500 font-normal">Up to ₹{{ rtrim(rtrim($coupon->maximum_discount, '0'), '.') }}</div>
                                @endif
                            @else
                                ₹{{ rtrim(rtrim($coupon->discount, '0'), '.') }} OFF
                            @endif
                            
                            @if($coupon->minimum_order_amount > 0)
                                <div class="text-xs text-gray-500 font-normal mt-0.5">Min Order: ₹{{ rtrim(rtrim($coupon->minimum_order_amount, '0'), '.') }}</div>
                            @endif
                        </td>
                        <td class="p-4">
                            <div class="flex items-center gap-2">
                                <div class="w-full bg-gray-200 rounded-full h-1.5 max-w-[100px]">
                                    @php
                                        $percent = 0;
                                        if($coupon->total_usage_limit > 0) {
                                            $percent = min(100, ($coupon->used_count / $coupon->total_usage_limit) * 100);
                                        }
                                    @endphp
                                    <div class="bg-blue-600 h-1.5 rounded-full" style="width: {{ $percent }}%"></div>
                                </div>
                                <span class="text-xs font-semibold">{{ $coupon->used_count }} / {{ $coupon->total_usage_limit ?: '∞' }}</span>
                            </div>
                            <div class="text-xs text-gray-500 mt-1">Per User: {{ $coupon->per_user_limit }}</div>
                        </td>
                        <td class="p-4 text-xs text-gray-600">
                            <div><span class="font-semibold">From:</span> {{ $coupon->starts_at ? $coupon->starts_at->format('d M Y') : 'Immediately' }}</div>
                            <div>
                                <span class="font-semibold">To:</span> 
                                @if($coupon->expires_at)
                                    <span class="{{ $coupon->expires_at->isPast() ? 'text-red-600 font-bold' : '' }}">
                                        {{ $coupon->expires_at->format('d M Y') }}
                                    </span>
                                @else
                                    Never expires
                                @endif
                            </div>
                        </td>
                        <td class="p-4 text-center">
                            <label class="relative inline-flex items-center cursor-pointer" title="Toggle Status">
                                <input type="checkbox" onchange="toggleStatus({{ $coupon->id }}, this.checked)" class="sr-only peer" {{ $coupon->is_active ? 'checked' : '' }}>
                                <div class="w-8 h-4 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-3 after:w-3 after:transition-all peer-checked:bg-green-500"></div>
                            </label>
                        </td>
                        <td class="p-4 text-right">
                            <div class="flex justify-end gap-2">
                                <a href="{{ route('admin.coupons.edit', $coupon->id) }}" class="p-1.5 text-blue-600 bg-blue-50 rounded hover:bg-blue-100 transition" title="Edit">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                                </a>
                                <form action="{{ route('admin.coupons.destroy', $coupon->id) }}" method="POST" class="inline" onsubmit="return confirm('Are you sure you want to delete this coupon?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="p-1.5 text-red-600 bg-red-50 rounded hover:bg-red-100 transition" title="Delete">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="p-8 text-center text-gray-500">
                            No coupons found. <a href="{{ route('admin.coupons.create') }}" class="text-maroon hover:underline font-semibold">Create one</a>.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@section('scripts')
<script>
    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
    });

    function toggleStatus(id, isChecked) {
        $.ajax({
            url: `/admin/coupons/${id}/toggle`,
            type: 'PATCH',
            data: { is_active: isChecked ? 1 : 0 },
            success: function(res) {
                const Toast = Swal.mixin({
                    toast: true, position: 'top-end', showConfirmButton: false, timer: 3000
                });
                Toast.fire({ icon: 'success', title: res.success });
            },
            error: function() {
                alert('Error updating status.');
                location.reload();
            }
        });
    }
</script>
@endsection
