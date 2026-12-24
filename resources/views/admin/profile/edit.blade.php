@extends('layouts.admin')

@section('title', 'Super Admin Profile')
@section('page-title', 'My Profile')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">

    @if(isset($errors) && $errors->any())
        <div class="p-4 bg-red-500/10 border border-red-500/20 text-red-700 rounded-xl text-sm shadow-sm">
            <p class="font-bold mb-1">Please correct the following errors:</p>
            <ul class="list-disc list-inside space-y-1 text-xs">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Profile Summary Header Card -->
    <div class="bg-white rounded-2xl border border-gray-200 p-6 shadow-sm flex flex-col sm:flex-row items-center gap-6">
        <div class="w-20 h-20 bg-gold text-white rounded-full flex items-center justify-center font-bold text-3xl shadow-md flex-shrink-0">
            {{ substr($user->name, 0, 1) }}
        </div>
        <div class="text-center sm:text-left space-y-1 flex-1">
            <div class="flex flex-wrap items-center justify-center sm:justify-start gap-3">
                <h3 class="text-2xl font-bold text-darkgray">{{ $user->name }}</h3>
                <span class="px-3 py-1 bg-maroon/10 text-maroon text-xs font-bold rounded-full uppercase tracking-wider">
                    {{ ucfirst($user->role) }}
                </span>
            </div>
            <p class="text-sm text-gray-500">{{ $user->email }}</p>
            <p class="text-xs text-gray-400">Account Created: {{ $user->created_at ? \Carbon\Carbon::parse($user->created_at)->format('M d, Y') : 'N/A' }}</p>
        </div>
    </div>

    <!-- Edit Personal Information -->
    <div class="bg-white rounded-2xl border border-gray-200 p-6 shadow-sm">
        <div class="border-b border-gray-100 pb-4 mb-6">
            <h4 class="text-lg font-bold text-darkgray flex items-center gap-2">
                <svg class="w-5 h-5 text-maroon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                </svg>
                Personal Details
            </h4>
            <p class="text-xs text-gray-400 mt-1">Update your administrative name, email address, and contact number.</p>
        </div>

        <form action="{{ route('admin.profile.update') }}" method="POST" class="space-y-4">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-darkgray uppercase tracking-wider mb-1.5">Full Name</label>
                    <input type="text" name="name" value="{{ old('name', $user->name) }}" required
                           class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-maroon focus:bg-white transition-all">
                </div>

                <div>
                    <label class="block text-xs font-bold text-darkgray uppercase tracking-wider mb-1.5">Email Address</label>
                    <input type="email" name="email" value="{{ old('email', $user->email) }}" required
                           class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-maroon focus:bg-white transition-all">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-darkgray uppercase tracking-wider mb-1.5">Mobile / Phone Number</label>
                <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" placeholder="Enter mobile number"
                       class="w-full md:w-1/2 px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-maroon focus:bg-white transition-all">
            </div>

            <div class="pt-4 flex justify-end">
                <button type="submit" class="px-6 py-2.5 bg-maroon text-white font-semibold rounded-xl text-sm shadow-md hover:bg-gold transition-colors duration-200">
                    Save Changes
                </button>
            </div>
        </form>
    </div>

    <!-- Security & Password Change -->
    <div class="bg-white rounded-2xl border border-gray-200 p-6 shadow-sm">
        <div class="border-b border-gray-100 pb-4 mb-6">
            <h4 class="text-lg font-bold text-darkgray flex items-center gap-2">
                <svg class="w-5 h-5 text-gold" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                </svg>
                Change Password
            </h4>
            <p class="text-xs text-gray-400 mt-1">Ensure your account uses a strong password to maintain administrator security.</p>
        </div>

        <form action="{{ route('admin.profile.password') }}" method="POST" class="space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label class="block text-xs font-bold text-darkgray uppercase tracking-wider mb-1.5">Current Password</label>
                <input type="password" name="current_password" required placeholder="••••••••"
                       class="w-full md:w-1/2 px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-maroon focus:bg-white transition-all">
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-darkgray uppercase tracking-wider mb-1.5">New Password</label>
                    <input type="password" name="password" required placeholder="At least 8 characters"
                           class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-maroon focus:bg-white transition-all">
                </div>

                <div>
                    <label class="block text-xs font-bold text-darkgray uppercase tracking-wider mb-1.5">Confirm New Password</label>
                    <input type="password" name="password_confirmation" required placeholder="Repeat new password"
                           class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-maroon focus:bg-white transition-all">
                </div>
            </div>

            <div class="pt-4 flex justify-end">
                <button type="submit" class="px-6 py-2.5 bg-darkgray text-white font-semibold rounded-xl text-sm shadow-md hover:bg-maroon transition-colors duration-200">
                    Update Password
                </button>
            </div>
        </form>
    </div>

</div>
@endsection
