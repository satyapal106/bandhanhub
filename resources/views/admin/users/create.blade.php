@extends('layouts.admin')

@section('title', 'Add New User Wizard')
@section('page-title', 'Users')

@section('scripts')
<style>
    [x-cloak] { display: none !important; }
    
    .step-line {
        position: absolute;
        top: 24px;
        left: 0;
        right: 0;
        height: 4px;
        background-color: #e2e8f0;
        transform: translateY(-50%);
        z-index: 0;
    }
    
    .step-progress {
        position: absolute;
        top: 24px;
        left: 0;
        height: 4px;
        background: linear-gradient(to right, #800000, #b91c1c);
        transform: translateY(-50%);
        z-index: 1;
        transition: width 0.5s ease-in-out;
    }
</style>
<script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
@endsection

@section('content')
<div class="max-w-5xl mx-auto pb-12" x-data="wizardForm()">
    
    <div class="flex flex-col sm:flex-row sm:items-center justify-between mb-8 gap-4">
        <div>
            <h2 class="text-3xl font-extrabold bg-clip-text text-transparent bg-gradient-to-r from-slate-900 to-slate-700 tracking-tight">Create New Profile</h2>
            <p class="text-sm text-gray-500 mt-1">Complete the wizard to add a full user profile to the system.</p>
        </div>
        <a href="{{ route('admin.users.index') }}" class="px-4 py-2 bg-white border border-gray-200 text-gray-700 font-semibold rounded-lg hover:bg-gray-50 transition text-sm flex items-center gap-2 shadow-sm">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            Back to Users
        </a>
    </div>

    <!-- Premium Progress Bar -->
    <div class="mb-10 relative px-4 sm:px-12">
        <div class="relative w-full">
            <div class="step-line rounded-full"></div>
            <div class="step-progress rounded-full" :style="'width: ' + ((step - 1) / (totalSteps - 1) * 100) + '%'"></div>
            
            <div class="relative z-10 flex justify-between">
                <!-- Step Loop -->
                <template x-for="i in totalSteps" :key="i">
                    <div class="flex flex-col items-center">
                        <div class="w-12 h-12 rounded-full flex items-center justify-center font-bold text-sm transition-all duration-500 shadow-sm border-[4px] relative z-10" 
                             :class="{
                                'bg-gradient-to-br from-maroon to-red-800 border-white text-white scale-110 shadow-xl shadow-maroon/30 ring-2 ring-maroon/20': step === i,
                                'bg-maroon border-white text-white': step > i,
                                'bg-slate-100 border-white text-slate-400': step < i
                             }">
                            <svg x-show="step > i" class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path></svg>
                            <span x-show="step <= i" x-text="i"></span>
                        </div>
                        <span class="mt-2 text-xs font-semibold hidden sm:block transition-colors duration-300" 
                              :class="step === i ? 'text-maroon font-extrabold' : (step > i ? 'text-maroon font-bold' : 'text-slate-400 font-medium')"
                              x-text="['Account', 'Personal', 'Career', 'Location', 'Family', 'Media'][i-1]"></span>
                    </div>
                </template>
            </div>
        </div>
    </div>

    @if($errors->any())
        <div class="bg-red-50 text-red-600 p-4 rounded-xl mb-6 text-sm border border-red-200 shadow-sm flex gap-3">
            <svg class="w-5 h-5 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <div>
                <strong class="font-bold">Please fix the following errors:</strong>
                <ul class="list-disc pl-5 mt-2 space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    <div class="bg-white rounded-[2rem] shadow-2xl shadow-slate-200/50 border border-slate-100 flex flex-col relative overflow-hidden">
        <form action="{{ route('admin.users.store') }}" method="POST" id="user-wizard-form" class="flex flex-col h-full" @submit="submitForm" enctype="multipart/form-data">
            @csrf
            
            <div class="p-6 sm:p-8 flex-1 min-h-[400px]">
                
                <!-- STEP 1: ACCOUNT DETAILS -->
                <div x-show="step === 1" x-transition:enter="transition ease-out duration-300 transform" x-transition:enter-start="opacity-0 translate-x-8" x-transition:enter-end="opacity-100 translate-x-0" x-cloak>
                    <div class="mb-8 flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-slate-100 pb-6">
                        <div class="flex items-center gap-4">
                            <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-maroon to-red-900 text-white flex items-center justify-center font-bold text-lg shadow-lg shadow-maroon/20 transform -rotate-3">1</div>
                            <div>
                                <h3 class="text-2xl font-extrabold text-slate-800 tracking-tight">Account Details</h3>
                                <p class="text-sm text-slate-500 font-medium mt-0.5">Basic login and profile information.</p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5 ml-1">Full Name <span class="text-red-500">*</span></label>
                            <input type="text" name="name" value="{{ old('name') }}" placeholder="Enter full name" required class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-800 placeholder-slate-400 focus:bg-white focus:border-maroon focus:ring-4 focus:ring-maroon/10 outline-none transition-all duration-200 shadow-sm hover:border-slate-300">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5 ml-1">Email Address <span class="text-red-500">*</span></label>
                            <input type="email" name="email" value="{{ old('email') }}" placeholder="Enter email address" required class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-800 placeholder-slate-400 focus:bg-white focus:border-maroon focus:ring-4 focus:ring-maroon/10 outline-none transition-all duration-200 shadow-sm hover:border-slate-300">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5 ml-1">Phone Number</label>
                            <input type="text" name="phone" value="{{ old('phone') }}" placeholder="Enter phone number" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-800 placeholder-slate-400 focus:bg-white focus:border-maroon focus:ring-4 focus:ring-maroon/10 outline-none transition-all duration-200 shadow-sm hover:border-slate-300">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5 ml-1">Gender / Profile For <span class="text-red-500">*</span></label>
                            <select name="gender" required class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-800 placeholder-slate-400 focus:bg-white focus:border-maroon focus:ring-4 focus:ring-maroon/10 outline-none transition-all duration-200 shadow-sm hover:border-slate-300">
                                <option value="">Select Gender</option>
                                <option value="male" {{ old('gender') == 'male' ? 'selected' : '' }}>Male</option>
                                <option value="female" {{ old('gender') == 'female' ? 'selected' : '' }}>Female</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5 ml-1">Password <span class="text-red-500">*</span></label>
                            <input type="password" name="password" placeholder="Enter a secure password" required class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-800 placeholder-slate-400 focus:bg-white focus:border-maroon focus:ring-4 focus:ring-maroon/10 outline-none transition-all duration-200 shadow-sm hover:border-slate-300">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5 ml-1">Initial Status <span class="text-red-500">*</span></label>
                            <select name="status" required class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-800 placeholder-slate-400 focus:bg-white focus:border-maroon focus:ring-4 focus:ring-maroon/10 outline-none transition-all duration-200 shadow-sm hover:border-slate-300">
                                <option value="pending_verification" {{ old('status') == 'pending_verification' ? 'selected' : '' }}>Pending Verification (Default)</option>
                                <option value="active" {{ old('status') == 'active' ? 'selected' : '' }}>Active (Approved)</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- STEP 2: PERSONAL & BACKGROUND -->
                <div x-show="step === 2" x-transition:enter="transition ease-out duration-300 transform" x-transition:enter-start="opacity-0 translate-x-8" x-transition:enter-end="opacity-100 translate-x-0" x-cloak>
                    <div class="mb-8 flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-slate-100 pb-6">
                        <div class="flex items-center gap-4">
                            <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-maroon to-red-900 text-white flex items-center justify-center font-bold text-lg shadow-lg shadow-maroon/20 transform -rotate-3">2</div>
                            <div>
                                <h3 class="text-2xl font-extrabold text-slate-800 tracking-tight">Personal & Background</h3>
                                <p class="text-sm text-slate-500 font-medium mt-0.5">Demographic and physical attributes.</p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5 ml-1">Date of Birth</label>
                            <input type="date" name="date_of_birth" value="{{ old('date_of_birth') }}" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-800 placeholder-slate-400 focus:bg-white focus:border-maroon focus:ring-4 focus:ring-maroon/10 outline-none transition-all duration-200 shadow-sm hover:border-slate-300">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5 ml-1">Marital Status</label>
                            <select name="marital_status" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-800 placeholder-slate-400 focus:bg-white focus:border-maroon focus:ring-4 focus:ring-maroon/10 outline-none transition-all duration-200 shadow-sm hover:border-slate-300">
                                <option value="">Select Status</option>
                                @foreach($maritalStatuses as $ms)
                                    <option value="{{ $ms->name }}" {{ old('marital_status') == $ms->name ? 'selected' : '' }}>{{ $ms->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5 ml-1">Religion</label>
                            <select name="religion" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-800 placeholder-slate-400 focus:bg-white focus:border-maroon focus:ring-4 focus:ring-maroon/10 outline-none transition-all duration-200 shadow-sm hover:border-slate-300">
                                <option value="">Select Religion</option>
                                @foreach($religions as $religion)
                                    <option value="{{ $religion->name }}" {{ old('religion') == $religion->name ? 'selected' : '' }}>{{ $religion->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5 ml-1">Community</label>
                            <select name="community_id" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-800 placeholder-slate-400 focus:bg-white focus:border-maroon focus:ring-4 focus:ring-maroon/10 outline-none transition-all duration-200 shadow-sm hover:border-slate-300">
                                <option value="">Select Community</option>
                                @foreach($communities as $comm)
                                    <option value="{{ $comm->id }}" {{ old('community_id') == $comm->id ? 'selected' : '' }}>{{ $comm->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5 ml-1">Mother Tongue</label>
                            <select name="mother_tongue" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-800 placeholder-slate-400 focus:bg-white focus:border-maroon focus:ring-4 focus:ring-maroon/10 outline-none transition-all duration-200 shadow-sm hover:border-slate-300">
                                <option value="">Select Language</option>
                                @foreach($motherTongues as $mt)
                                    <option value="{{ $mt->name }}" {{ old('mother_tongue') == $mt->name ? 'selected' : '' }}>{{ $mt->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1.5 ml-1">Height</label>
                                <select name="height" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-800 placeholder-slate-400 focus:bg-white focus:border-maroon focus:ring-4 focus:ring-maroon/10 outline-none transition-all duration-200 shadow-sm hover:border-slate-300">
                                    <option value="">Select</option>
                                    @foreach($heights as $h)
                                        <option value="{{ $h->name }}" {{ old('height') == $h->name ? 'selected' : '' }}>{{ $h->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1.5 ml-1">Weight</label>
                                <select name="weight" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-800 placeholder-slate-400 focus:bg-white focus:border-maroon focus:ring-4 focus:ring-maroon/10 outline-none transition-all duration-200 shadow-sm hover:border-slate-300">
                                    <option value="">Select</option>
                                    @foreach($weights as $w)
                                        <option value="{{ $w->name }}" {{ old('weight') == $w->name ? 'selected' : '' }}>{{ $w->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1.5 ml-1">Body Type</label>
                                <select name="body_type" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-800 placeholder-slate-400 focus:bg-white focus:border-maroon focus:ring-4 focus:ring-maroon/10 outline-none transition-all duration-200 shadow-sm hover:border-slate-300">
                                    <option value="">Select</option>
                                    @foreach($bodyTypes as $bt)
                                        <option value="{{ $bt->name }}" {{ old('body_type') == $bt->name ? 'selected' : '' }}>{{ $bt->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1.5 ml-1">Skin Tone</label>
                                <select name="complexion" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-800 placeholder-slate-400 focus:bg-white focus:border-maroon focus:ring-4 focus:ring-maroon/10 outline-none transition-all duration-200 shadow-sm hover:border-slate-300">
                                    <option value="">Select</option>
                                    @foreach($skinTones as $st)
                                        <option value="{{ $st->name }}" {{ old('complexion') == $st->name ? 'selected' : '' }}>{{ $st->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                </div> <!-- CRITICAL FIX: Closed Step 2 correctly! -->

                <!-- STEP 3: EDUCATION & CAREER -->
                <div x-show="step === 3" x-transition:enter="transition ease-out duration-300 transform" x-transition:enter-start="opacity-0 translate-x-8" x-transition:enter-end="opacity-100 translate-x-0" x-cloak>
                    <div class="mb-8 flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-slate-100 pb-6">
                        <div class="flex items-center gap-4">
                            <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-maroon to-red-900 text-white flex items-center justify-center font-bold text-lg shadow-lg shadow-maroon/20 transform -rotate-3">3</div>
                            <div>
                                <h3 class="text-2xl font-extrabold text-slate-800 tracking-tight">Education & Career</h3>
                                <p class="text-sm text-slate-500 font-medium mt-0.5">Qualifications, profession, and income details.</p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5 ml-1">Highest Education Level</label>
                            <select name="education_level" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-800 placeholder-slate-400 focus:bg-white focus:border-maroon focus:ring-4 focus:ring-maroon/10 outline-none transition-all duration-200 shadow-sm hover:border-slate-300">
                                <option value="">Select Education</option>
                                @foreach($educationFields as $edu)
                                    <option value="{{ $edu->name }}" {{ old('education_level') == $edu->name ? 'selected' : '' }}>{{ $edu->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5 ml-1">Education Field</label>
                            <select name="education_field" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-800 placeholder-slate-400 focus:bg-white focus:border-maroon focus:ring-4 focus:ring-maroon/10 outline-none transition-all duration-200 shadow-sm hover:border-slate-300">
                                <option value="">Select Field</option>
                                @foreach($educationFields as $edu)
                                    <option value="{{ $edu->name }}" {{ old('education_field') == $edu->name ? 'selected' : '' }}>{{ $edu->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5 ml-1">Profession / Occupation</label>
                            <select name="profession" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-800 placeholder-slate-400 focus:bg-white focus:border-maroon focus:ring-4 focus:ring-maroon/10 outline-none transition-all duration-200 shadow-sm hover:border-slate-300">
                                <option value="">Select Profession</option>
                                @foreach($occupations as $occ)
                                    <option value="{{ $occ->name }}" {{ old('profession') == $occ->name ? 'selected' : '' }}>{{ $occ->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5 ml-1">Employed in Govt Sector?</label>
                            <select name="employed_in_govt" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-800 placeholder-slate-400 focus:bg-white focus:border-maroon focus:ring-4 focus:ring-maroon/10 outline-none transition-all duration-200 shadow-sm hover:border-slate-300">
                                <option value="no" {{ old('employed_in_govt') == 'no' ? 'selected' : '' }}>No</option>
                                <option value="yes" {{ old('employed_in_govt') == 'yes' ? 'selected' : '' }}>Yes</option>
                            </select>
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-slate-700 mb-1.5 ml-1">Annual Income</label>
                            <select name="annual_income" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-800 placeholder-slate-400 focus:bg-white focus:border-maroon focus:ring-4 focus:ring-maroon/10 outline-none transition-all duration-200 shadow-sm hover:border-slate-300">
                                <option value="">Select Income Range</option>
                                @foreach($incomeRanges as $income)
                                    <option value="{{ $income->name }}" {{ old('annual_income') == $income->name ? 'selected' : '' }}>{{ $income->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                <!-- STEP 4: LOCATION & LIFESTYLE -->
                <div x-show="step === 4" x-transition:enter="transition ease-out duration-300 transform" x-transition:enter-start="opacity-0 translate-x-8" x-transition:enter-end="opacity-100 translate-x-0" x-cloak>
                    <div class="mb-8 flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-slate-100 pb-6">
                        <div class="flex items-center gap-4">
                            <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-maroon to-red-900 text-white flex items-center justify-center font-bold text-lg shadow-lg shadow-maroon/20 transform -rotate-3">4</div>
                            <div>
                                <h3 class="text-2xl font-extrabold text-slate-800 tracking-tight">Location & Lifestyle</h3>
                                <p class="text-sm text-slate-500 font-medium mt-0.5">Current residence and daily habits.</p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5 ml-1">Country</label>
                            <select name="country" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-800 placeholder-slate-400 focus:bg-white focus:border-maroon focus:ring-4 focus:ring-maroon/10 outline-none transition-all duration-200 shadow-sm hover:border-slate-300">
                                <option value="">Select Country</option>
                                @foreach($countries as $country)
                                    <option value="{{ $country->name }}" {{ old('country') == $country->name ? 'selected' : '' }}>{{ $country->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5 ml-1">State</label>
                            <select name="state" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-800 placeholder-slate-400 focus:bg-white focus:border-maroon focus:ring-4 focus:ring-maroon/10 outline-none transition-all duration-200 shadow-sm hover:border-slate-300">
                                <option value="">Select State</option>
                                @foreach($states as $state)
                                    <option value="{{ $state->name }}" {{ old('state') == $state->name ? 'selected' : '' }}>{{ $state->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5 ml-1">City</label>
                            <select name="city" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-800 placeholder-slate-400 focus:bg-white focus:border-maroon focus:ring-4 focus:ring-maroon/10 outline-none transition-all duration-200 shadow-sm hover:border-slate-300">
                                <option value="">Select City</option>
                                @foreach($cities as $city)
                                    <option value="{{ $city->name }}" {{ old('city') == $city->name ? 'selected' : '' }}>{{ $city->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5 ml-1">Diet</label>
                            <select name="diet" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-800 placeholder-slate-400 focus:bg-white focus:border-maroon focus:ring-4 focus:ring-maroon/10 outline-none transition-all duration-200 shadow-sm hover:border-slate-300">
                                <option value="">Select Diet</option>
                                @foreach($dietTypes as $diet)
                                    <option value="{{ $diet->name }}" {{ old('diet') == $diet->name ? 'selected' : '' }}>{{ $diet->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-slate-700 mb-1.5 ml-1">About Me (Bio)</label>
                            <textarea name="bio" rows="4" placeholder="Write a few words about the user, their hobbies, and lifestyle..." class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-800 placeholder-slate-400 focus:bg-white focus:border-maroon focus:ring-4 focus:ring-maroon/10 outline-none transition-all duration-200 shadow-sm hover:border-slate-300">{{ old('bio') }}</textarea>
                        </div>
                    </div>
                </div>

                <!-- STEP 5: FAMILY DETAILS -->
                <div x-show="step === 5" x-transition:enter="transition ease-out duration-300 transform" x-transition:enter-start="opacity-0 translate-x-8" x-transition:enter-end="opacity-100 translate-x-0" x-cloak>
                    <div class="mb-8 flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-slate-100 pb-6">
                        <div class="flex items-center gap-4">
                            <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-maroon to-red-900 text-white flex items-center justify-center font-bold text-lg shadow-lg shadow-maroon/20 transform -rotate-3">5</div>
                            <div>
                                <h3 class="text-2xl font-extrabold text-slate-800 tracking-tight">Family Details</h3>
                                <p class="text-sm text-slate-500 font-medium mt-0.5">Family background and immediate relations.</p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5 ml-1">Family Type</label>
                            <select name="family_type" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-800 placeholder-slate-400 focus:bg-white focus:border-maroon focus:ring-4 focus:ring-maroon/10 outline-none transition-all duration-200 shadow-sm hover:border-slate-300">
                                <option value="">Select Family Type</option>
                                @foreach($familyTypes as $ft)
                                    <option value="{{ $ft->name }}" {{ old('family_type') == $ft->name ? 'selected' : '' }}>{{ $ft->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5 ml-1">Family Values</label>
                            <select name="family_values" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-800 placeholder-slate-400 focus:bg-white focus:border-maroon focus:ring-4 focus:ring-maroon/10 outline-none transition-all duration-200 shadow-sm hover:border-slate-300">
                                <option value="">Select Family Values</option>
                                @foreach($familyValues as $fv)
                                    <option value="{{ $fv->name }}" {{ old('family_values') == $fv->name ? 'selected' : '' }}>{{ $fv->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5 ml-1">Current Location</label>
                            <input type="text" name="native_place" value="{{ old('native_place') }}" placeholder="Enter current location" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-800 placeholder-slate-400 focus:bg-white focus:border-maroon focus:ring-4 focus:ring-maroon/10 outline-none transition-all duration-200 shadow-sm hover:border-slate-300">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5 ml-1">Home Location</label>
                            <input type="text" name="family_location" value="{{ old('family_location') }}" placeholder="Enter home location" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-800 placeholder-slate-400 focus:bg-white focus:border-maroon focus:ring-4 focus:ring-maroon/10 outline-none transition-all duration-200 shadow-sm hover:border-slate-300">
                        </div>
                        
                        <div class="md:col-span-2 border-t border-gray-100 pt-6 mt-2">
                            <h4 class="font-bold text-gray-800 mb-4 flex items-center gap-2">
                                <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                                Parents & Siblings
                            </h4>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 bg-gray-50 p-4 rounded-xl border border-gray-100">
                                <div>
                                    <label class="block text-sm font-medium text-slate-700 mb-1.5 ml-1">Father's Name & Occupation</label>
                                    <input type="text" name="father_name" placeholder="Father's Name" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-800 placeholder-slate-400 focus:bg-white focus:border-maroon focus:ring-4 focus:ring-maroon/10 outline-none transition-all duration-200 shadow-sm hover:border-slate-300 mb-4">
                                    <input type="text" name="father_occupation" placeholder="Occupation" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-800 placeholder-slate-400 focus:bg-white focus:border-maroon focus:ring-4 focus:ring-maroon/10 outline-none transition-all duration-200 shadow-sm hover:border-slate-300">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-slate-700 mb-1.5 ml-1">Mother's Name & Occupation</label>
                                    <input type="text" name="mother_name" placeholder="Mother's Name" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-800 placeholder-slate-400 focus:bg-white focus:border-maroon focus:ring-4 focus:ring-maroon/10 outline-none transition-all duration-200 shadow-sm hover:border-slate-300 mb-4">
                                    <input type="text" name="mother_occupation" placeholder="Occupation" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-800 placeholder-slate-400 focus:bg-white focus:border-maroon focus:ring-4 focus:ring-maroon/10 outline-none transition-all duration-200 shadow-sm hover:border-slate-300">
                                </div>
                                
                                <div class="grid grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-xs font-medium text-slate-600 mb-1.5 ml-1 uppercase tracking-wide">Total Brothers</label>
                                        <input type="number" name="brothers_count" min="0" value="{{ old('brothers_count', 0) }}" placeholder="0" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-800 placeholder-slate-400 focus:bg-white focus:border-maroon focus:ring-4 focus:ring-maroon/10 outline-none transition-all duration-200 shadow-sm hover:border-slate-300">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-slate-600 mb-1.5 ml-1 uppercase tracking-wide">Married Brothers</label>
                                        <input type="number" name="married_brothers" min="0" value="{{ old('married_brothers', 0) }}" placeholder="0" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-800 placeholder-slate-400 focus:bg-white focus:border-maroon focus:ring-4 focus:ring-maroon/10 outline-none transition-all duration-200 shadow-sm hover:border-slate-300">
                                    </div>
                                </div>
                                
                                <div class="grid grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-xs font-medium text-slate-600 mb-1.5 ml-1 uppercase tracking-wide">Total Sisters</label>
                                        <input type="number" name="sisters_count" min="0" value="{{ old('sisters_count', 0) }}" placeholder="0" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-800 placeholder-slate-400 focus:bg-white focus:border-maroon focus:ring-4 focus:ring-maroon/10 outline-none transition-all duration-200 shadow-sm hover:border-slate-300">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-slate-600 mb-1.5 ml-1 uppercase tracking-wide">Married Sisters</label>
                                        <input type="number" name="married_sisters" min="0" value="{{ old('married_sisters', 0) }}" placeholder="0" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-800 placeholder-slate-400 focus:bg-white focus:border-maroon focus:ring-4 focus:ring-maroon/10 outline-none transition-all duration-200 shadow-sm hover:border-slate-300">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- STEP 6: PHOTOS & MEDIA -->
                <div x-show="step === 6" x-transition:enter="transition ease-out duration-300 transform" x-transition:enter-start="opacity-0 translate-x-8" x-transition:enter-end="opacity-100 translate-x-0" x-cloak>
                    <div class="mb-8 flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-slate-100 pb-6">
                        <div class="flex items-center gap-4">
                            <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-maroon to-red-900 text-white flex items-center justify-center font-bold text-lg shadow-lg shadow-maroon/20 transform -rotate-3">6</div>
                            <div>
                                <h3 class="text-2xl font-extrabold text-slate-800 tracking-tight">Photos & Media</h3>
                                <p class="text-sm text-slate-500 font-medium mt-0.5">Upload profile photo and gallery images.</p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="grid grid-cols-1 gap-8">
                        <!-- Profile Photo Upload -->
                        <div class="relative w-full rounded-2xl border-2 border-dashed border-slate-300 bg-slate-50 p-8 text-center hover:bg-slate-100 hover:border-maroon transition-all duration-300 group cursor-pointer">
                            <input type="file" name="profile_photo" accept="image/*" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10">
                            <div class="flex flex-col items-center justify-center pointer-events-none">
                                <div class="w-16 h-16 mb-4 rounded-full bg-white shadow-sm flex items-center justify-center text-slate-400 group-hover:text-maroon group-hover:scale-110 transition-transform duration-300">
                                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/></svg>
                                </div>
                                <h4 class="text-lg font-bold text-slate-800 mb-1">Main Profile Photo</h4>
                                <p class="text-sm text-slate-500 font-medium">Drag & drop or click</p>
                                <p class="text-xs text-slate-400 mt-2">Accepted formats: JPG, PNG, WEBP (Max 2MB)</p>
                            </div>
                        </div>

                        <!-- Gallery Images Upload -->
                        <div class="relative w-full rounded-2xl border-2 border-dashed border-slate-300 bg-slate-50 p-8 text-center hover:bg-slate-100 hover:border-maroon transition-all duration-300 group cursor-pointer mt-2">
                            <input type="file" name="gallery_images[]" multiple accept="image/*" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10">
                            <div class="flex flex-col items-center justify-center pointer-events-none">
                                <div class="w-16 h-16 mb-4 rounded-full bg-white shadow-sm flex items-center justify-center text-slate-400 group-hover:text-maroon group-hover:scale-110 transition-transform duration-300">
                                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                </div>
                                <h4 class="text-lg font-bold text-slate-800 mb-1">Gallery Images</h4>
                                <p class="text-sm text-slate-500 font-medium">Drag & drop or click</p>
                                <p class="text-xs text-slate-400 mt-2">You can select multiple images to build the gallery.</p>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
            
            <!-- STICKY FOOTER NAVIGATION -->
            <div class="sticky bottom-0 bg-white/80 backdrop-blur-xl border-t border-slate-200/60 p-4 sm:px-10 sm:py-6 z-20 flex justify-between items-center shadow-[0_-10px_30px_rgba(0,0,0,0.03)]">
                <!-- Left: Previous -->
                <div class="w-1/3 flex justify-start">
                    <button type="button" x-show="step > 1" @click="step--" class="flex items-center gap-2 px-6 py-3 bg-white text-slate-700 font-semibold rounded-xl hover:bg-slate-50 hover:text-slate-900 transition-all duration-200 text-sm border-2 border-slate-200 hover:border-slate-300 focus:outline-none focus:ring-4 focus:ring-slate-100 active:scale-95" x-cloak>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"/></svg>
                        <span class="hidden sm:inline">Previous Step</span>
                        <span class="sm:hidden">Back</span>
                    </button>
                </div>
                
                <!-- Center: Step Counter -->
                <div class="w-1/3 flex justify-center">
                    <span class="text-sm font-bold text-maroon bg-maroon/10 px-4 py-1.5 rounded-full" x-text="`Step ${step} of ${totalSteps}`"></span>
                </div>
                
                <!-- Right: Next / Submit -->
                <div class="w-1/3 flex justify-end">
                    <button type="button" x-show="step < totalSteps" @click="validateAndNext()" class="flex items-center gap-2 px-8 py-3 bg-gradient-to-r from-maroon to-red-800 text-white font-bold rounded-xl hover:from-red-800 hover:to-maroon transition-all duration-300 text-sm shadow-xl shadow-maroon/20 hover:shadow-2xl hover:shadow-maroon/30 focus:outline-none focus:ring-4 focus:ring-maroon/30 active:scale-95">
                        <span class="hidden sm:inline">Next Step</span>
                        <span class="sm:hidden">Next</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
                    </button>
                    
                    <button type="submit" x-show="step === totalSteps" :disabled="isSubmitting" :class="{'opacity-75 cursor-not-allowed': isSubmitting}" class="flex items-center gap-2 px-8 py-3 bg-gradient-to-r from-emerald-600 to-emerald-500 text-white font-bold rounded-xl hover:from-emerald-700 hover:to-emerald-600 transition-all duration-300 text-sm shadow-xl shadow-emerald-500/20 hover:shadow-2xl hover:shadow-emerald-500/30 focus:outline-none focus:ring-4 focus:ring-emerald-500/30 active:scale-95" x-cloak>
                        <svg x-show="!isSubmitting" class="w-4 h-4 hidden sm:block" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                        <svg x-show="isSubmitting" class="animate-spin h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        <span x-text="isSubmitting ? 'Saving...' : 'Complete & Save'"></span>
                    </button>
                </div>
            </div>
            
        </form>
    </div>
</div>

<script>
    function wizardForm() {
        return {
            step: 1,
            totalSteps: 6,
            isSubmitting: false,
            validateAndNext() {
                // Find current active step container
                const currentContainer = document.querySelector(`[x-show="step === ${this.step}"]`);
                if (!currentContainer) {
                    this.step++;
                    return;
                }
                
                // Get all inputs inside the active step
                const inputs = currentContainer.querySelectorAll('input, select, textarea');
                let isValid = true;
                let firstInvalid = null;
                
                // Check HTML5 validation state
                inputs.forEach(input => {
                    if (!input.checkValidity()) {
                        isValid = false;
                        if (!firstInvalid) firstInvalid = input;
                        input.classList.add('border-red-500', 'ring-red-500', 'bg-red-50');
                    } else {
                        input.classList.remove('border-red-500', 'ring-red-500', 'bg-red-50');
                    }
                });
                
                if (!isValid) {
                    // Scroll to the first error smoothly
                    firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    // Trigger the native browser tooltip to explain why it's invalid
                    firstInvalid.reportValidity();
                } else {
                    // Advance to next step and scroll to top
                    this.step++;
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                }
            },
            submitForm(e) {
                // Prevent double submission
                if (this.isSubmitting) {
                    e.preventDefault();
                    return;
                }
                this.isSubmitting = true;
            }
        }
    }
</script>
@endsection
