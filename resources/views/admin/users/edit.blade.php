@extends('layouts.admin')

@section('title', 'Edit User Profile: ' . $user->name)
@section('page-title', 'Users')

@section('scripts')
<script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
@endsection

@section('content')
<div class="max-w-5xl mx-auto pb-12" x-data="{ activeTab: 'account' }">
    
    <div class="flex items-center justify-between mb-6">
        <div>
            <h2 class="text-2xl font-bold text-gray-800">Edit User: {{ $user->name }}</h2>
            <p class="text-sm text-gray-500 mt-1">Update account and profile details.</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('admin.users.show', $user->id) }}" class="px-4 py-2 bg-gray-100 text-gray-700 font-semibold rounded-lg hover:bg-gray-200 transition text-sm flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                View Profile
            </a>
            <button type="submit" form="edit-form" class="px-6 py-2 bg-maroon text-white font-semibold rounded-lg hover:bg-gold transition text-sm flex items-center gap-2 shadow-sm">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                Save Changes
            </button>
        </div>
    </div>

    @if($errors->any())
        <div class="bg-red-50 text-red-600 p-4 rounded-lg mb-6 text-sm border border-red-200 shadow-sm">
            <strong>Please fix the following errors:</strong>
            <ul class="list-disc pl-5 mt-2">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden flex flex-col md:flex-row min-h-[600px]">
        
        <!-- Sidebar Navigation -->
        <div class="w-full md:w-64 bg-gray-50 border-r border-gray-200 p-4 shrink-0">
            <nav class="flex flex-col space-y-1">
                <button type="button" @click="activeTab = 'account'" :class="{'bg-maroon text-white shadow-sm': activeTab === 'account', 'text-gray-700 hover:bg-gray-200': activeTab !== 'account'}" class="px-4 py-3 rounded-lg text-sm font-semibold text-left transition-colors flex justify-between items-center group">
                    Account & Auth
                    <svg class="w-4 h-4 opacity-50 group-hover:opacity-100 transition" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </button>
                <button type="button" @click="activeTab = 'personal'" :class="{'bg-maroon text-white shadow-sm': activeTab === 'personal', 'text-gray-700 hover:bg-gray-200': activeTab !== 'personal'}" class="px-4 py-3 rounded-lg text-sm font-semibold text-left transition-colors flex justify-between items-center group">
                    Personal Info
                    <svg class="w-4 h-4 opacity-50 group-hover:opacity-100 transition" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </button>
                <button type="button" @click="activeTab = 'career'" :class="{'bg-maroon text-white shadow-sm': activeTab === 'career', 'text-gray-700 hover:bg-gray-200': activeTab !== 'career'}" class="px-4 py-3 rounded-lg text-sm font-semibold text-left transition-colors flex justify-between items-center group">
                    Education & Career
                    <svg class="w-4 h-4 opacity-50 group-hover:opacity-100 transition" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </button>
                <button type="button" @click="activeTab = 'lifestyle'" :class="{'bg-maroon text-white shadow-sm': activeTab === 'lifestyle', 'text-gray-700 hover:bg-gray-200': activeTab !== 'lifestyle'}" class="px-4 py-3 rounded-lg text-sm font-semibold text-left transition-colors flex justify-between items-center group">
                    Location & Lifestyle
                    <svg class="w-4 h-4 opacity-50 group-hover:opacity-100 transition" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </button>
                <button type="button" @click="activeTab = 'family'" :class="{'bg-maroon text-white shadow-sm': activeTab === 'family', 'text-gray-700 hover:bg-gray-200': activeTab !== 'family'}" class="px-4 py-3 rounded-lg text-sm font-semibold text-left transition-colors flex justify-between items-center group">
                    Family Details
                    <svg class="w-4 h-4 opacity-50 group-hover:opacity-100 transition" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </button>
                <button type="button" @click="activeTab = 'media'" :class="{'bg-maroon text-white shadow-sm': activeTab === 'media', 'text-gray-700 hover:bg-gray-200': activeTab !== 'media'}" class="px-4 py-3 rounded-lg text-sm font-semibold text-left transition-colors flex justify-between items-center group">
                    Photos & Media
                    <svg class="w-4 h-4 opacity-50 group-hover:opacity-100 transition" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </button>
            </nav>
        </div>

        <!-- Form Content -->
        <div class="flex-1 p-6 md:p-8">
            <form id="edit-form" action="{{ route('admin.users.update', $user->id) }}" method="POST" enctype="multipart/form-data">
                @csrf @method('PUT')

                <!-- ACCOUNT & AUTH -->
                <div x-show="activeTab === 'account'">
                    <h3 class="text-xl font-bold text-gray-800 mb-6 border-b border-gray-100 pb-2">Account & Auth</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Full Name <span class="text-red-500">*</span></label>
                            <input type="text" name="name" value="{{ old('name', $user->name) }}" required class="w-full rounded-lg border-gray-300 focus:border-maroon focus:ring-maroon text-sm p-2.5 border">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Email Address <span class="text-red-500">*</span></label>
                            <input type="email" name="email" value="{{ old('email', $user->email) }}" required class="w-full rounded-lg border-gray-300 focus:border-maroon focus:ring-maroon text-sm p-2.5 border">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Phone Number</label>
                            <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" class="w-full rounded-lg border-gray-300 focus:border-maroon focus:ring-maroon text-sm p-2.5 border">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Gender <span class="text-red-500">*</span></label>
                            <select name="gender" required class="w-full rounded-lg border-gray-300 focus:border-maroon focus:ring-maroon text-sm p-2.5 border bg-white">
                                <option value="male" {{ old('gender', $user->gender) == 'male' ? 'selected' : '' }}>Male</option>
                                <option value="female" {{ old('gender', $user->gender) == 'female' ? 'selected' : '' }}>Female</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">New Password (Leave blank to keep current)</label>
                            <input type="password" name="password" class="w-full rounded-lg border-gray-300 focus:border-maroon focus:ring-maroon text-sm p-2.5 border" placeholder="Min 8 chars">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Account Status <span class="text-red-500">*</span></label>
                            <select name="status" required class="w-full rounded-lg border-gray-300 focus:border-maroon focus:ring-maroon text-sm p-2.5 border bg-white">
                                <option value="active" {{ old('status', $user->status) == 'active' ? 'selected' : '' }}>Active</option>
                                <option value="pending_verification" {{ old('status', $user->status) == 'pending_verification' ? 'selected' : '' }}>Pending Verification</option>
                                <option value="suspended" {{ old('status', $user->status) == 'suspended' ? 'selected' : '' }}>Suspended</option>
                                <option value="blocked" {{ old('status', $user->status) == 'blocked' ? 'selected' : '' }}>Blocked</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- PERSONAL INFO -->
                <div x-show="activeTab === 'personal'" style="display: none;">
                    <h3 class="text-xl font-bold text-gray-800 mb-6 border-b border-gray-100 pb-2">Personal Info</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Date of Birth</label>
                            <input type="date" name="date_of_birth" value="{{ old('date_of_birth', $user->profile?->date_of_birth) }}" class="w-full rounded-lg border-gray-300 focus:border-maroon focus:ring-maroon text-sm p-2.5 border">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Marital Status</label>
                            <select name="marital_status" class="w-full rounded-lg border-gray-300 focus:border-maroon focus:ring-maroon text-sm p-2.5 border bg-white">
                                <option value="">Select Status</option>
                                @foreach($maritalStatuses as $ms)
                                    <option value="{{ $ms->name }}" {{ old('marital_status', $user->profile?->marital_status) == $ms->name ? 'selected' : '' }}>{{ $ms->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Religion</label>
                            <select name="religion" class="w-full rounded-lg border-gray-300 focus:border-maroon focus:ring-maroon text-sm p-2.5 border bg-white">
                                <option value="">Select Religion</option>
                                @foreach($religions as $religion)
                                    <option value="{{ $religion->name }}" {{ old('religion', $user->profile?->religion) == $religion->name ? 'selected' : '' }}>{{ $religion->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Community</label>
                            <select name="community_id" class="w-full rounded-lg border-gray-300 focus:border-maroon focus:ring-maroon text-sm p-2.5 border bg-white">
                                <option value="">Select Community</option>
                                @foreach($communities as $comm)
                                    <option value="{{ $comm->id }}" {{ old('community_id', $user->profile?->community_id) == $comm->id ? 'selected' : '' }}>{{ $comm->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Mother Tongue</label>
                            <select name="mother_tongue" class="w-full rounded-lg border-gray-300 focus:border-maroon focus:ring-maroon text-sm p-2.5 border bg-white">
                                <option value="">Select Language</option>
                                @foreach($motherTongues as $mt)
                                    <option value="{{ $mt->name }}" {{ old('mother_tongue', $user->profile?->mother_tongue) == $mt->name ? 'selected' : '' }}>{{ $mt->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-1">Height</label>
                                <select name="height" class="w-full rounded-lg border-gray-300 focus:border-maroon focus:ring-maroon text-sm p-2.5 border bg-white">
                                    <option value="">Select</option>
                                    @foreach($heights as $h)
                                        <option value="{{ $h->name }}" {{ old('height', $user->profile?->height) == $h->name ? 'selected' : '' }}>{{ $h->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-1">Weight</label>
                                <select name="weight" class="w-full rounded-lg border-gray-300 focus:border-maroon focus:ring-maroon text-sm p-2.5 border bg-white">
                                    <option value="">Select</option>
                                    @foreach($weights as $w)
                                        <option value="{{ $w->name }}" {{ old('weight', $user->profile?->weight) == $w->name ? 'selected' : '' }}>{{ $w->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-1">Body Type</label>
                                <select name="body_type" class="w-full rounded-lg border-gray-300 focus:border-maroon focus:ring-maroon text-sm p-2.5 border bg-white">
                                    <option value="">Select</option>
                                    @foreach($bodyTypes as $bt)
                                        <option value="{{ $bt->name }}" {{ old('body_type', $user->profile?->body_type) == $bt->name ? 'selected' : '' }}>{{ $bt->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-1">Skin Tone</label>
                                <select name="complexion" class="w-full rounded-lg border-gray-300 focus:border-maroon focus:ring-maroon text-sm p-2.5 border bg-white">
                                    <option value="">Select</option>
                                    @foreach($skinTones as $st)
                                        <option value="{{ $st->name }}" {{ old('complexion', $user->profile?->complexion) == $st->name ? 'selected' : '' }}>{{ $st->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- EDUCATION & CAREER -->
                <div x-show="activeTab === 'career'" style="display: none;">
                    <h3 class="text-xl font-bold text-gray-800 mb-6 border-b border-gray-100 pb-2">Education & Career</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Highest Education Level</label>
                            <select name="education_level" class="w-full rounded-lg border-gray-300 focus:border-maroon focus:ring-maroon text-sm p-2.5 border bg-white">
                                <option value="">Select Education</option>
                                @foreach($educationFields as $edu)
                                    <option value="{{ $edu->name }}" {{ old('education_level', $user->profile?->education_level) == $edu->name ? 'selected' : '' }}>{{ $edu->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Education Field</label>
                            <select name="education_field" class="w-full rounded-lg border-gray-300 focus:border-maroon focus:ring-maroon text-sm p-2.5 border bg-white">
                                <option value="">Select Field</option>
                                @foreach($educationFields as $edu)
                                    <option value="{{ $edu->name }}" {{ old('education_field', $user->profile?->education_field) == $edu->name ? 'selected' : '' }}>{{ $edu->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Profession / Occupation</label>
                            <select name="profession" class="w-full rounded-lg border-gray-300 focus:border-maroon focus:ring-maroon text-sm p-2.5 border bg-white">
                                <option value="">Select Profession</option>
                                @foreach($occupations as $occ)
                                    <option value="{{ $occ->name }}" {{ old('profession', $user->profile?->profession) == $occ->name ? 'selected' : '' }}>{{ $occ->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Employed in Govt Sector?</label>
                            <select name="employed_in_govt" class="w-full rounded-lg border-gray-300 focus:border-maroon focus:ring-maroon text-sm p-2.5 border bg-white">
                                <option value="no" {{ old('employed_in_govt', $user->profile?->employed_in_govt ? 'yes' : 'no') == 'no' ? 'selected' : '' }}>No</option>
                                <option value="yes" {{ old('employed_in_govt', $user->profile?->employed_in_govt ? 'yes' : 'no') == 'yes' ? 'selected' : '' }}>Yes</option>
                            </select>
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Annual Income</label>
                            <select name="annual_income" class="w-full rounded-lg border-gray-300 focus:border-maroon focus:ring-maroon text-sm p-2.5 border bg-white">
                                <option value="">Select Income Range</option>
                                @foreach($incomeRanges as $income)
                                    <option value="{{ $income->name }}" {{ old('annual_income', $user->profile?->annual_income) == $income->name ? 'selected' : '' }}>{{ $income->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                <!-- LOCATION & LIFESTYLE -->
                <div x-show="activeTab === 'lifestyle'" style="display: none;">
                    <h3 class="text-xl font-bold text-gray-800 mb-6 border-b border-gray-100 pb-2">Location & Lifestyle</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Country</label>
                            <select name="country" class="w-full rounded-lg border-gray-300 focus:border-maroon focus:ring-maroon text-sm p-2.5 border bg-white">
                                <option value="">Select Country</option>
                                @foreach($countries as $country)
                                    <option value="{{ $country->name }}" {{ old('country', $user->profile?->country) == $country->name ? 'selected' : '' }}>{{ $country->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">State</label>
                            <select name="state" class="w-full rounded-lg border-gray-300 focus:border-maroon focus:ring-maroon text-sm p-2.5 border bg-white">
                                <option value="">Select State</option>
                                @foreach($states as $state)
                                    <option value="{{ $state->name }}" {{ old('state', $user->profile?->state) == $state->name ? 'selected' : '' }}>{{ $state->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">City</label>
                            <select name="city" class="w-full rounded-lg border-gray-300 focus:border-maroon focus:ring-maroon text-sm p-2.5 border bg-white">
                                <option value="">Select City</option>
                                @foreach($cities as $city)
                                    <option value="{{ $city->name }}" {{ old('city', $user->profile?->city) == $city->name ? 'selected' : '' }}>{{ $city->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Diet</label>
                            <select name="diet" class="w-full rounded-lg border-gray-300 focus:border-maroon focus:ring-maroon text-sm p-2.5 border bg-white">
                                <option value="">Select Diet</option>
                                @foreach($dietTypes as $diet)
                                    <option value="{{ $diet->name }}" {{ old('diet', $user->profile?->diet) == $diet->name ? 'selected' : '' }}>{{ $diet->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-sm font-semibold text-gray-700 mb-1">About Me (Bio)</label>
                            <textarea name="bio" rows="4" class="w-full rounded-lg border-gray-300 focus:border-maroon focus:ring-maroon text-sm p-2.5 border">{{ old('bio', $user->profile?->bio) }}</textarea>
                        </div>
                    </div>
                </div>

                <!-- FAMILY DETAILS -->
                <div x-show="activeTab === 'family'" style="display: none;">
                    <h3 class="text-xl font-bold text-gray-800 mb-6 border-b border-gray-100 pb-2">Family Details</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Family Type</label>
                            <select name="family_type" class="w-full rounded-lg border-gray-300 focus:border-maroon focus:ring-maroon text-sm p-2.5 border bg-white">
                                <option value="">Select Family Type</option>
                                @foreach($familyTypes as $ft)
                                    <option value="{{ $ft->name }}" {{ old('family_type', $user->familyDetail?->family_type) == $ft->name ? 'selected' : '' }}>{{ $ft->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Family Values</label>
                            <select name="family_values" class="w-full rounded-lg border-gray-300 focus:border-maroon focus:ring-maroon text-sm p-2.5 border bg-white">
                                <option value="">Select Family Values</option>
                                @foreach($familyValues as $fv)
                                    <option value="{{ $fv->name }}" {{ old('family_values', $user->familyDetail?->family_values) == $fv->name ? 'selected' : '' }}>{{ $fv->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Current Location</label>
                            <input type="text" name="native_place" value="{{ old('native_place', $user->familyDetail?->native_place) }}" class="w-full rounded-lg border-gray-300 focus:border-maroon focus:ring-maroon text-sm p-2.5 border">
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Home Location</label>
                            <input type="text" name="family_location" value="{{ old('family_location', $user->familyDetail?->family_location) }}" class="w-full rounded-lg border-gray-300 focus:border-maroon focus:ring-maroon text-sm p-2.5 border">
                        </div>
                        
                        <div class="md:col-span-2 border-t border-gray-100 pt-4 mt-2">
                            <h4 class="font-semibold text-gray-700 mb-4">Parents & Siblings</h4>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <label class="block text-sm font-semibold text-gray-700 mb-1">Father's Name & Occupation</label>
                                    <input type="text" name="father_name" value="{{ old('father_name', $user->familyDetail?->father_name) }}" placeholder="Name" class="w-full rounded-lg border-gray-300 text-sm p-2.5 border mb-2">
                                    <input type="text" name="father_occupation" value="{{ old('father_occupation', $user->familyDetail?->father_occupation) }}" placeholder="Occupation" class="w-full rounded-lg border-gray-300 text-sm p-2.5 border">
                                </div>
                                <div>
                                    <label class="block text-sm font-semibold text-gray-700 mb-1">Mother's Name & Occupation</label>
                                    <input type="text" name="mother_name" value="{{ old('mother_name', $user->familyDetail?->mother_name) }}" placeholder="Name" class="w-full rounded-lg border-gray-300 text-sm p-2.5 border mb-2">
                                    <input type="text" name="mother_occupation" value="{{ old('mother_occupation', $user->familyDetail?->mother_occupation) }}" placeholder="Occupation" class="w-full rounded-lg border-gray-300 text-sm p-2.5 border">
                                </div>
                                
                                <div class="grid grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-700 mb-1">Total Brothers</label>
                                        <input type="number" name="brothers_count" min="0" value="{{ old('brothers_count', $user->familyDetail?->brothers_count ?? 0) }}" class="w-full rounded-lg border-gray-300 text-sm p-2.5 border">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-700 mb-1">Married Brothers</label>
                                        <input type="number" name="married_brothers" min="0" value="{{ old('married_brothers', $user->familyDetail?->married_brothers ?? 0) }}" class="w-full rounded-lg border-gray-300 text-sm p-2.5 border">
                                    </div>
                                </div>
                                
                                <div class="grid grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-700 mb-1">Total Sisters</label>
                                        <input type="number" name="sisters_count" min="0" value="{{ old('sisters_count', $user->familyDetail?->sisters_count ?? 0) }}" class="w-full rounded-lg border-gray-300 text-sm p-2.5 border">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-700 mb-1">Married Sisters</label>
                                        <input type="number" name="married_sisters" min="0" value="{{ old('married_sisters', $user->familyDetail?->married_sisters ?? 0) }}" class="w-full rounded-lg border-gray-300 text-sm p-2.5 border">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- PHOTOS & MEDIA -->
                <div x-show="activeTab === 'media'" x-cloak>
                    <h3 class="text-xl font-bold text-gray-800 mb-6 border-b border-gray-100 pb-2">Photos & Media</h3>
                    
                    <div class="space-y-8">
                        <!-- Profile Photo -->
                        <div class="bg-gray-50 p-6 rounded-xl border border-gray-100">
                            <h4 class="font-bold text-gray-800 mb-4 flex items-center gap-2">Main Profile Photo</h4>
                            <div class="flex flex-col sm:flex-row gap-6 items-start">
                                @if($user->profile_photo)
                                    <div class="shrink-0 relative group">
                                        <img src="{{ Storage::url($user->profile_photo) }}" alt="Profile Photo" class="w-32 h-32 object-cover rounded-xl shadow-sm border-2 border-gray-200">
                                    </div>
                                @else
                                    <div class="shrink-0 w-32 h-32 bg-gray-200 rounded-xl flex items-center justify-center text-gray-400">
                                        <svg class="w-12 h-12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                    </div>
                                @endif
                                
                                <div class="flex-1">
                                    <label class="block text-sm font-semibold text-gray-700 mb-2">Upload New Photo (Replaces current)</label>
                                    <input type="file" name="profile_photo" accept="image/*" class="block w-full text-sm text-gray-500 file:mr-4 file:py-2.5 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-maroon file:text-white hover:file:bg-red-700 transition file:cursor-pointer bg-white border border-gray-200 rounded-lg shadow-sm">
                                </div>
                            </div>
                        </div>

                        <!-- Gallery Images -->
                        <div class="bg-gray-50 p-6 rounded-xl border border-gray-100">
                            <h4 class="font-bold text-gray-800 mb-4 flex items-center gap-2">Gallery Images</h4>
                            
                            @if($user->photos && $user->photos->count() > 0)
                                <div class="mb-6">
                                    <label class="block text-sm font-semibold text-gray-700 mb-3">Current Images (Select to delete)</label>
                                    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-4">
                                        @foreach($user->photos as $photo)
                                            <div class="relative group rounded-lg overflow-hidden border border-gray-200 shadow-sm aspect-square bg-gray-100">
                                                <img src="{{ Storage::url($photo->path) }}" alt="Gallery Image" class="w-full h-full object-cover">
                                                <label class="absolute inset-0 bg-black/50 opacity-0 group-hover:opacity-100 flex items-center justify-center cursor-pointer transition-opacity text-white text-sm font-bold flex-col gap-2">
                                                    <input type="checkbox" name="delete_photos[]" value="{{ $photo->id }}" class="w-5 h-5 rounded text-red-600 focus:ring-red-500 border-gray-300">
                                                    <span>Delete</span>
                                                </label>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">Upload Additional Images</label>
                                <input type="file" name="gallery_images[]" multiple accept="image/*" class="block w-full text-sm text-gray-500 file:mr-4 file:py-2.5 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-gray-800 file:text-white hover:file:bg-gray-700 transition file:cursor-pointer bg-white border border-gray-200 rounded-lg shadow-sm">
                            </div>
                        </div>
                    </div>
                </div>

            </form>
        </div>
    </div>

</div>
@endsection
