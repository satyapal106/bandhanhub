<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use App\Models\Plan;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class AdminCouponController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('role:Super Admin|Admin'),
        ];
    }

    public function index()
    {
        $coupons = Coupon::latest()->get();
        return view('admin.coupons.index', compact('coupons'));
    }

    public function create()
    {
        $plans = Plan::active()->get();
        return view('admin.coupons.form', compact('plans'));
    }

    public function store(Request $request)
    {
        $data = $this->validateCoupon($request);
        
        $coupon = Coupon::create($data);
        
        activity()->performedOn($coupon)
            ->causedBy(auth()->user())
            ->log('Created discount coupon: ' . $coupon->code);
            
        return redirect()->route('admin.coupons.index')->with('success', 'Coupon created successfully.');
    }

    public function edit(Coupon $coupon)
    {
        $plans = Plan::active()->get();
        return view('admin.coupons.form', compact('coupon', 'plans'));
    }

    public function update(Request $request, Coupon $coupon)
    {
        $data = $this->validateCoupon($request, $coupon->id);
        
        $coupon->update($data);
        
        activity()->performedOn($coupon)
            ->causedBy(auth()->user())
            ->log('Updated discount coupon: ' . $coupon->code);

        return redirect()->route('admin.coupons.index')->with('success', 'Coupon updated successfully.');
    }

    public function destroy(Coupon $coupon)
    {
        $code = $coupon->code;
        $coupon->delete();
        
        activity()->causedBy(auth()->user())
            ->log('Deleted discount coupon: ' . $code);
            
        return redirect()->route('admin.coupons.index')->with('success', 'Coupon deleted successfully.');
    }

    public function toggleActive(Request $request, Coupon $coupon)
    {
        $coupon->update(['is_active' => $request->boolean('is_active')]);
        return response()->json(['success' => 'Coupon status updated.']);
    }

    private function validateCoupon(Request $request, $id = null)
    {
        $rules = [
            'code' => 'required|string|max:50|unique:coupons,code' . ($id ? ',' . $id : ''),
            'type' => 'required|in:percentage,flat',
            'discount' => 'required|numeric|min:0',
            'minimum_order_amount' => 'nullable|numeric|min:0',
            'maximum_discount' => 'nullable|numeric|min:0',
            'per_user_limit' => 'required|integer|min:1',
            'total_usage_limit' => 'nullable|integer|min:1',
            'starts_at' => 'nullable|date',
            'expires_at' => 'nullable|date|after_or_equal:starts_at',
            'applicable_plans' => 'nullable|array',
            'applicable_users' => 'nullable|array',
            'first_purchase_only' => 'boolean',
            'is_active' => 'boolean',
        ];

        return $request->validate($rules);
    }
}
