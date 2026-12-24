@extends('layouts.dashboard')

@section('title', 'Edit Profile')
@section('page-title', 'My Profile')
@section('page-subtitle', 'Keep your profile updated to attract better matches')

@section('styles')
<style>
    .tab-btn { transition: all 0.2s ease; }
    .tab-btn.active {
        background: linear-gradient(135deg, #8d1329, #b5193a);
        color: white;
        box-shadow: 0 4px 12px rgba(141,19,41,0.3);
    }
    .tab-panel { display: none; }
    .tab-panel.active { display: block; animation: fadeIn 0.3s ease; }
    .form-input {
        width: 100%; padding: 0.75rem 1rem;
        border: 1px solid #e5e7eb;
        border-radius: 0.75rem;
        background: white;
        font-size: 0.875rem;
        color: #2f2f2f;
        transition: all 0.2s ease;
    }
    .form-input:focus {
        outline: none;
        border-color: #c89b3c;
        box-shadow: 0 0 0 3px rgba(200,155,60,0.12);
    }
    .form-label { display: block; font-size: 0.75rem; font-weight: 600; color: #2f2f2f; margin-bottom: 0.375rem; text-transform: uppercase; letter-spacing: 0.05em; }
    .save-btn {
        background: linear-gradient(135deg, #8d1329, #b5193a);
        color: white; font-weight: 700;
        padding: 0.75rem 2rem; border-radius: 9999px;
        border: none; cursor: pointer;
        transition: all 0.2s ease;
        box-shadow: 0 4px 15px rgba(141,19,41,0.3);
    }
    .save-btn:hover { transform: translateY(-1px); box-shadow: 0 8px 20px rgba(141,19,41,0.4); }
    @keyframes fadeIn { from { opacity:0; transform:translateY(5px); } to { opacity:1; transform:translateY(0); } }
</style>
@endsection

@section('content')
@php
    $profile = $user->profile;
    $family  = $user->familyDetail;
    $pref    = $user->partnerPreference;
    $horoscope = $user->horoscopeDetail;

    $religions       = $religions ?? \App\Models\Religion::where('is_active', true)->orderBy('sort_order')->get();
    $communities     = $communities ?? \App\Models\Community::with('religion')->where('is_active', true)->orderBy('name')->get();
    $motherTongues   = $motherTongues ?? \App\Models\MotherTongue::where('is_active', true)->orderBy('name')->get();
    $maritalStatuses = $maritalStatuses ?? \App\Models\MaritalStatus::where('is_active', true)->orderBy('sort_order')->get();
    $heights         = $heights ?? \App\Models\Height::where('is_active', true)->orderBy('sort_order')->get();
    $weights         = $weights ?? \App\Models\Weight::where('is_active', true)->orderBy('sort_order')->get();
    $qualifications  = $qualifications ?? \App\Models\Qualification::where('is_active', true)->orderBy('sort_order')->get();
    $occupations     = $occupations ?? \App\Models\Occupation::where('is_active', true)->orderBy('sort_order')->get();
    $incomeRanges    = $incomeRanges ?? \App\Models\IncomeRange::where('is_active', true)->orderBy('sort_order')->get();
    $dietTypes       = $dietTypes ?? \App\Models\DietType::where('is_active', true)->orderBy('sort_order')->get();
    $familyTypes     = $familyTypes ?? \App\Models\FamilyType::where('is_active', true)->orderBy('sort_order')->get();
    $familyValues    = $familyValues ?? \App\Models\FamilyValue::where('is_active', true)->orderBy('sort_order')->get();
    $familyStatuses  = $familyStatuses ?? \App\Models\FamilyStatus::where('is_active', true)->orderBy('sort_order')->get();
    $hobbies         = $hobbies ?? \App\Models\Hobby::where('is_active', true)->orderBy('sort_order')->get();

    $completion = $profile?->profile_completion ?? 0;
    $hasCustomPhoto = !empty($user->profile_photo) || $user->photos()->where('is_primary', true)->exists();
@endphp

<div class="animate-fadeIn space-y-6">

    {{-- ── Hero Profile Header Card with Quick Photo Update ────────────────── --}}
    <div class="bg-white rounded-3xl border border-gold/15 p-6 sm:p-8 shadow-sm relative overflow-hidden">
        <div class="absolute -top-12 -right-12 w-48 h-48 bg-gradient-to-br from-gold/10 to-maroon/10 rounded-full blur-2xl pointer-events-none"></div>

        <div class="flex flex-col md:flex-row items-center md:items-start gap-6 relative z-10">
            {{-- Profile Photo with Interactive Hover / Upload --}}
            <div class="relative group flex-shrink-0">
                <div class="w-28 h-28 sm:w-32 sm:h-32 rounded-full overflow-hidden border-4 border-gold/30 shadow-lg relative bg-cream">
                    <img id="heroAvatarImg" src="{{ $user->photo_url }}" alt="{{ $user->name }}"
                         class="w-full h-full object-cover object-top transition-transform duration-300 group-hover:scale-105"
                         onerror="this.onerror=null; this.src='{{ \App\Models\User::defaultPhotoUrl($user->gender) }}';">

                    {{-- Hover Overlay with Camera Icon --}}
                    <label for="heroPhotoInput"
                           class="absolute inset-0 bg-black/50 text-white flex flex-col items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity cursor-pointer">
                        <svg class="w-7 h-7 mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                        <span class="text-[11px] font-semibold tracking-wide">Change Photo</span>
                    </label>
                </div>

                {{-- Camera Badge Button on Avatar Bottom-Right --}}
                <label for="heroPhotoInput"
                       class="absolute bottom-1 right-1 w-9 h-9 bg-gradient-to-r from-maroon to-[#b5193a] text-white rounded-full flex items-center justify-center shadow-md cursor-pointer hover:scale-110 transition-transform"
                       title="Click to update profile image">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                </label>

                {{-- Hidden Form for Direct Avatar Upload --}}
                <form id="heroPhotoForm" action="{{ route('profile.photo.update') }}" method="POST" enctype="multipart/form-data" class="hidden">
                    @csrf
                    <input type="file" id="heroPhotoInput" name="profile_photo" accept="image/jpeg,image/png,image/webp" onchange="handleHeroPhotoSelect(this)">
                </form>
            </div>

            {{-- User Details & Profile Metrics --}}
            <div class="flex-1 text-center md:text-left">
                <div class="flex flex-wrap items-center justify-center md:justify-start gap-3">
                    <h1 class="text-2xl sm:text-3xl font-serif font-bold text-darkgray">{{ $user->name }}</h1>
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-maroon/10 text-maroon border border-maroon/20">
                        {{ $user->profile_id }}
                    </span>
                    @if($user->is_verified_profile)
                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                        <svg class="w-3.5 h-3.5 text-emerald-600" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                        Verified
                    </span>
                    @endif
                </div>

                <p class="text-sm text-gray-500 mt-1 flex flex-wrap items-center justify-center md:justify-start gap-2">
                    <span>{{ ucfirst($user->gender ?? 'Profile') }}</span>
                    @if($profile?->date_of_birth)
                        <span>•</span>
                        <span>{{ $profile->age }} yrs</span>
                    @endif
                    @if($profile?->city)
                        <span>•</span>
                        <span>{{ $profile->city }}, {{ $profile->state }}</span>
                    @endif
                    @if($profile?->profession)
                        <span>•</span>
                        <span>{{ $profile->profession }}</span>
                    @endif
                </p>

                {{-- Progress Bar --}}
                <div class="mt-4 max-w-md">
                    <div class="flex justify-between items-center text-xs mb-1.5">
                        <span class="font-medium text-gray-600">Profile Completeness</span>
                        <span class="font-bold text-maroon text-sm">{{ $completion }}%</span>
                    </div>
                    <div class="h-2 w-full bg-cream rounded-full overflow-hidden border border-gold/20">
                        <div class="h-full bg-gradient-to-r from-maroon via-gold to-maroon rounded-full transition-all duration-700" style="width: {{ $completion }}%"></div>
                    </div>
                </div>

                {{-- Action Buttons --}}
                <div class="mt-5 flex flex-wrap items-center justify-center md:justify-start gap-3">
                    <label for="heroPhotoInput" class="inline-flex items-center gap-2 px-4 py-2 bg-maroon text-white text-xs font-bold rounded-xl shadow-sm hover:opacity-90 cursor-pointer transition-transform hover:-translate-y-0.5">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                        Change Profile Image
                    </label>

                    <button onclick="showTab('photos')" class="inline-flex items-center gap-2 px-4 py-2 bg-white text-darkgray text-xs font-bold rounded-xl border border-gold/30 hover:border-maroon hover:text-maroon transition-colors shadow-sm">
                        <svg class="w-4 h-4 text-gold" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                        </svg>
                        Photo Gallery ({{ $user->photos->count() }})
                    </button>

                    @if($hasCustomPhoto)
                    <form action="{{ route('profile.photo.remove') }}" method="POST" onsubmit="return confirm('Remove your custom profile picture and reset to default avatar?');">
                        @csrf
                        <button type="submit" class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold text-gray-500 hover:text-red-600 transition-colors">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                            </svg>
                            Remove Photo
                        </button>
                    </form>
                    @endif
                </div>

                {{-- Client-Side Upload Progress / Preview Confirmation Bar --}}
                <div id="photoPreviewBar" class="hidden mt-4 p-3 bg-gold/10 border border-gold/30 rounded-2xl flex flex-col sm:flex-row items-center justify-between gap-3 animate-fadeIn">
                    <div class="flex items-center gap-3">
                        <img id="photoBarThumb" class="w-10 h-10 rounded-full object-cover border border-gold" src="" alt="Selected Preview">
                        <div>
                            <p class="text-xs font-bold text-darkgray" id="photoBarFilename">New photo selected</p>
                            <p class="text-[11px] text-gray-500">Ready to save as your profile picture.</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button" onclick="cancelHeroPhoto()" class="px-3 py-1.5 text-xs text-gray-500 hover:text-darkgray font-semibold rounded-lg bg-white border border-gray-200">
                            Cancel
                        </button>
                        <button type="button" id="confirmUploadBtn" onclick="submitHeroPhoto()" class="px-4 py-1.5 text-xs text-white font-bold rounded-lg bg-maroon hover:opacity-90 flex items-center gap-1.5">
                            <span id="confirmUploadBtnText">Upload & Save</span>
                            <span id="confirmUploadSpinner" class="hidden animate-spin">⌛</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ── Tab Navigation ────────────────────────────────────────────────── --}}
    <div class="flex flex-wrap gap-2">
        @foreach([
            ['id' => 'basic',       'label' => '👤 Basic Info'],
            ['id' => 'photos',      'label' => '📸 Photos & Gallery (' . $user->photos->count() . ')'],
            ['id' => 'education',   'label' => '🎓 Education & Career'],
            ['id' => 'family',      'label' => '👨‍👩‍👧 Family Details'],
            ['id' => 'horoscope',   'label' => '📜 Horoscope Details'],
            ['id' => 'preferences', 'label' => '💑 Partner Preferences'],
            ['id' => 'account',     'label' => '⚙️ Account Settings'],
        ] as $tab)
        <button onclick="showTab('{{ $tab['id'] }}')" id="tab-btn-{{ $tab['id'] }}"
                class="tab-btn px-4 py-2.5 rounded-full text-sm font-semibold text-gray-600 bg-white border border-gold/20 hover:border-maroon/30 shadow-xs">
            {{ $tab['label'] }}
        </button>
        @endforeach
    </div>

    {{-- ── Tab: Basic Info ─────────────────────────────────────────────── --}}
    <div id="tab-basic" class="tab-panel bg-white rounded-3xl border border-gold/10 p-6 sm:p-8 shadow-sm">
        <div class="flex items-center justify-between pb-4 mb-6 border-b border-gray-100">
            <div>
                <h2 class="font-serif text-xl font-bold text-darkgray">Basic Information</h2>
                <p class="text-xs text-gray-400 mt-0.5">Enter your basic identity and lifestyle details</p>
            </div>
            <span class="text-xs font-semibold text-maroon bg-maroon/10 px-3 py-1 rounded-full">Primary Details</span>
        </div>

        <form method="POST" action="{{ route('profile.update.basic') }}">
            @csrf @method('PATCH')
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                <div>
                    <label class="form-label">Full Name *</label>
                    <input type="text" name="name" value="{{ old('name', $user->name) }}" class="form-input" required placeholder="Your full name">
                    @error('name')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="form-label flex items-center justify-between">
                        <span>Phone Number</span>
                        <span class="text-[10px] text-emerald-600 font-bold lowercase tracking-normal flex items-center gap-1">
                            <svg class="w-3 h-3 text-emerald-500" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                            Verified
                        </span>
                    </label>
                    <div class="relative">
                        <input type="tel" value="{{ $user->phone }}" class="form-input bg-gray-50 text-gray-600 font-semibold cursor-not-allowed pr-10 border-gray-200" disabled readonly>
                        <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none text-gray-400">
                            🔒
                        </div>
                    </div>
                    <p class="text-[10px] text-gray-400 mt-1">Verified mobile number is protected for security.</p>
                </div>
                <div>
                    <label class="form-label flex items-center justify-between">
                        <span>Email Address</span>
                        <span class="text-[10px] text-emerald-600 font-bold lowercase tracking-normal flex items-center gap-1">
                            <svg class="w-3 h-3 text-emerald-500" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                            Registered
                        </span>
                    </label>
                    <div class="relative">
                        <input type="email" value="{{ $user->email }}" class="form-input bg-gray-50 text-gray-600 font-semibold cursor-not-allowed pr-10 border-gray-200" disabled readonly>
                        <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none text-gray-400">
                            ✉️
                        </div>
                    </div>
                    <p class="text-[10px] text-gray-400 mt-1">Registered account email address.</p>
                </div>
                <div>
                    <label class="form-label">Date of Birth</label>
                    <input type="date" name="date_of_birth" value="{{ old('date_of_birth', $profile?->date_of_birth?->format('Y-m-d')) }}" class="form-input">
                    @error('date_of_birth')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="form-label">Religion</label>
                    <select name="religion" id="profileReligion" class="form-input">
                        <option value="">Select Religion</option>
                        @foreach($religions as $r)
                        <option value="{{ $r->name }}" {{ ($profile?->religion === $r->name || old('religion') === $r->name) ? 'selected' : '' }}>{{ $r->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label">Community / Caste</label>
                    <select name="community_id" id="profileCommunity" class="form-input" data-selected="{{ old('community_id', $profile?->community_id) }}">
                        <option value="">Select Community</option>
                    </select>
                </div>
                <div>
                    <label class="form-label">Mother Tongue</label>
                    <select name="mother_tongue" class="form-input">
                        <option value="">Select Language</option>
                        @foreach($motherTongues as $lang)
                        <option value="{{ $lang->name }}" {{ ($profile?->mother_tongue === $lang->name || old('mother_tongue') === $lang->name) ? 'selected' : '' }}>{{ $lang->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label">Marital Status</label>
                    <select name="marital_status" class="form-input">
                        <option value="">Select Marital Status</option>
                        @foreach($maritalStatuses as $ms)
                        <option value="{{ $ms->name }}" {{ ($profile?->marital_status === $ms->name || old('marital_status') === $ms->name) ? 'selected' : '' }}>{{ $ms->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label">Height</label>
                    <select name="height" class="form-input">
                        <option value="">Select Height</option>
                        @foreach($heights as $h)
                        <option value="{{ $h->name }}" {{ ($profile?->height === $h->name || old('height') === $h->name) ? 'selected' : '' }}>{{ $h->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label">Weight</label>
                    <select name="weight" class="form-input">
                        <option value="">Select Weight</option>
                        @foreach($weights as $w)
                        <option value="{{ $w->name }}" {{ ($profile?->weight === $w->name || old('weight') === $w->name) ? 'selected' : '' }}>{{ $w->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label">Diet</label>
                    <select name="diet" class="form-input">
                        <option value="">Select Diet</option>
                        @foreach($dietTypes as $d)
                        <option value="{{ $d->name }}" {{ ($profile?->diet === $d->name || old('diet') === $d->name) ? 'selected' : '' }}>{{ $d->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label">City</label>
                    <input type="text" name="city" value="{{ old('city', $profile?->city) }}" class="form-input" placeholder="Your city">
                </div>
                <div>
                    <label class="form-label">State</label>
                    <input type="text" name="state" value="{{ old('state', $profile?->state) }}" class="form-input" placeholder="Your state">
                </div>
                <div>
                    <label class="form-label">Country</label>
                    <input type="text" name="country" value="{{ old('country', $profile?->country ?? 'India') }}" class="form-input">
                </div>
                <div>
                    <label class="form-label">Pincode / Postal Code</label>
                    <input type="text" name="pincode" value="{{ old('pincode', $profile?->pincode) }}" class="form-input" placeholder="e.g. 110001">
                </div>
            </div>

            <div class="mt-6">
                <label class="form-label mb-2">Hobbies & Interests <span class="text-xs font-normal text-gray-500">(Select multiple, max 7)</span></label>
                <div class="flex flex-wrap gap-2">
                    @php
                        $userHobbiesArr = array_filter(array_map('trim', explode(',', $profile?->hobbies ?? '')));
                    @endphp
                    @foreach($hobbies as $hb)
                        <label class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full border border-gray-200 bg-gray-50 hover:bg-gold/10 text-xs font-medium text-gray-700 cursor-pointer transition-all has-[:checked]:bg-maroon has-[:checked]:text-white has-[:checked]:border-maroon">
                            <input type="checkbox" name="hobbies[]" value="{{ $hb->name }}" class="hidden" {{ in_array($hb->name, $userHobbiesArr) ? 'checked' : '' }}>
                            <span>{{ $hb->name }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="mt-6">
                <label class="form-label">About Me</label>
                <textarea name="bio" rows="4" class="form-input" placeholder="Write a short introduction about yourself, your values, family background, and what kind of life partner you are looking for...">{{ old('bio', $profile?->bio) }}</textarea>
            </div>

            <div class="mt-6 flex justify-end">
                <button type="submit" class="save-btn">Save Basic Info</button>
            </div>
        </form>
    </div>

    {{-- ── Tab: Photos & Gallery ────────────────────────────────────────── --}}
    <div id="tab-photos" class="tab-panel bg-white rounded-3xl border border-gold/10 p-6 sm:p-8 shadow-sm">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-4 mb-6 border-b border-gray-100 gap-2">
            <div>
                <h2 class="font-serif text-xl font-bold text-darkgray">Manage Profile Photos</h2>
                <p class="text-xs text-gray-400 mt-0.5">Upload photos to get 10x more profile visits and partner requests</p>
            </div>
            <span class="text-xs font-semibold text-gray-500 bg-cream px-3 py-1.5 rounded-full border border-gold/20 self-start sm:self-auto">
                📸 {{ $user->photos->count() }}/10 Photos Uploaded
            </span>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            {{-- Upload Card --}}
            <div class="lg:col-span-1">
                <div class="p-6 rounded-2xl border-2 border-dashed border-gold/40 bg-cream/30 hover:border-maroon transition-colors text-center">
                    <form method="POST" action="{{ route('profile.photos.upload') }}" enctype="multipart/form-data">
                        @csrf
                        <div class="w-16 h-16 mx-auto mb-3 bg-maroon/10 rounded-full flex items-center justify-center text-maroon">
                            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                            </svg>
                        </div>
                        <h4 class="font-serif font-bold text-darkgray text-base mb-1">Add New Photo</h4>
                        <p class="text-xs text-gray-500 mb-4">JPG, PNG, or WebP up to 5MB</p>

                        <label for="galleryPhotoInput" class="inline-block w-full py-2.5 px-4 bg-white border border-gold/30 hover:border-maroon text-maroon text-xs font-bold rounded-xl cursor-pointer shadow-xs transition-colors">
                            📁 Select Image from Computer
                        </label>
                        <input type="file" id="galleryPhotoInput" name="photo" accept="image/*" class="hidden" onchange="previewGalleryPhoto(this)">

                        <div id="galleryPreviewContainer" class="hidden mt-4">
                            <img id="galleryPhotoPreview" class="w-full h-44 object-cover rounded-xl border border-gold/20 shadow-xs">
                            <label class="flex items-center justify-center gap-2 mt-3 cursor-pointer">
                                <input type="checkbox" name="is_primary" value="1" checked class="w-4 h-4 rounded accent-maroon">
                                <span class="text-xs font-semibold text-darkgray">Set as Primary Profile Photo</span>
                            </label>
                            <button type="submit" class="mt-3 w-full bg-gradient-to-r from-maroon to-[#b5193a] text-white font-bold py-2.5 rounded-xl shadow-md hover:opacity-90 transition-opacity text-xs">
                                Upload Photo Now
                            </button>
                        </div>

                        @error('photo')
                        <p class="mt-2 text-xs text-red-600 font-semibold">{{ $message }}</p>
                        @enderror
                    </form>

                    <div class="mt-6 p-4 bg-white rounded-xl text-left border border-gray-100 shadow-xs">
                        <p class="text-[11px] font-bold text-darkgray uppercase tracking-wider mb-2">💡 Photo Guidelines</p>
                        <ul class="space-y-1 text-xs text-gray-500">
                            <li>✅ Solo front-facing portrait photo</li>
                            <li>✅ Natural smile in bright daylight</li>
                            <li>❌ Avoid sunglasses, blur, or masks</li>
                            <li>❌ Avoid group pictures</li>
                        </ul>
                    </div>
                </div>
            </div>

            {{-- Photos Grid --}}
            <div class="lg:col-span-2">
                @if($user->photos->isEmpty())
                <div class="p-12 text-center rounded-2xl border border-gold/20 bg-cream/20">
                    <div class="w-16 h-16 mx-auto mb-3 bg-white rounded-full flex items-center justify-center text-gray-300 shadow-xs">
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                    </div>
                    <h3 class="font-serif font-bold text-darkgray text-lg mb-1">No Photos Uploaded Yet</h3>
                    <p class="text-xs text-gray-500 max-w-sm mx-auto">Upload your first photo to complete your profile and appear in member search results.</p>
                </div>
                @else
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-4">
                    @foreach($user->photos as $photo)
                    <div class="relative group bg-white rounded-2xl overflow-hidden border {{ $photo->is_primary ? 'border-2 border-maroon shadow-md' : 'border-gray-200' }} shadow-xs">
                        <img src="{{ $photo->url }}" alt="Profile photo" class="w-full h-44 object-cover object-top">

                        {{-- Primary badge --}}
                        @if($photo->is_primary)
                        <div class="absolute top-2 left-2 bg-gradient-to-r from-maroon to-[#b5193a] text-white text-[11px] font-bold px-2.5 py-1 rounded-full shadow-md flex items-center gap-1">
                            ⭐ Profile Photo
                        </div>
                        @endif

                        {{-- Actions overlay --}}
                        <div class="absolute inset-0 bg-black/60 opacity-0 group-hover:opacity-100 transition-opacity flex flex-col items-center justify-center gap-2 p-2">
                            @if(!$photo->is_primary)
                            <form method="POST" action="{{ route('profile.photos.primary', $photo->id) }}">
                                @csrf @method('PATCH')
                                <button type="submit" class="w-full text-white text-xs bg-gold hover:bg-gold/90 px-3 py-1.5 rounded-full font-bold shadow-xs transition-colors flex items-center justify-center gap-1">
                                    ⭐ Set as Profile Photo
                                </button>
                            </form>
                            @endif

                            <form method="POST" action="{{ route('profile.photos.delete', $photo->id) }}" onsubmit="return confirm('Are you sure you want to delete this photo?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="w-full text-white text-xs bg-red-600/90 hover:bg-red-600 px-3 py-1.5 rounded-full font-semibold shadow-xs transition-colors flex items-center justify-center gap-1">
                                    🗑️ Delete Photo
                                </button>
                            </form>
                        </div>
                    </div>
                    @endforeach
                </div>
                @endif
            </div>
        </div>
    </div>

    {{-- ── Tab: Education & Career ─────────────────────────────────────── --}}
    <div id="tab-education" class="tab-panel bg-white rounded-3xl border border-gold/10 p-6 sm:p-8 shadow-sm">
        <div class="flex items-center justify-between pb-4 mb-6 border-b border-gray-100">
            <div>
                <h2 class="font-serif text-xl font-bold text-darkgray">Education & Career</h2>
                <p class="text-xs text-gray-400 mt-0.5">Share your qualifications, employment, and income details</p>
            </div>
            <span class="text-xs font-semibold text-maroon bg-maroon/10 px-3 py-1 rounded-full">Career Background</span>
        </div>

        <form method="POST" action="{{ route('profile.update.education') }}">
            @csrf @method('PATCH')
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                <div>
                    <label class="form-label">Highest Education</label>
                    <select name="education_level" class="form-input">
                        <option value="">Select Education Level</option>
                        @foreach($qualifications as $e)
                        <option value="{{ $e->name }}" {{ ($profile?->education_level === $e->name || old('education_level') === $e->name) ? 'selected' : '' }}>{{ $e->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label">Field of Study</label>
                    <input type="text" name="education_field" value="{{ old('education_field', $profile?->education_field) }}" class="form-input" placeholder="e.g. Computer Science, Finance">
                </div>
                <div>
                    <label class="form-label">College / University</label>
                    <input type="text" name="college" value="{{ old('college', $profile?->college) }}" class="form-input" placeholder="Your institution name">
                </div>
                <div>
                    <label class="form-label">Profession / Occupation</label>
                    <select name="profession" class="form-input">
                        <option value="">Select Profession</option>
                        @foreach($occupations as $occ)
                        <option value="{{ $occ->name }}" {{ ($profile?->profession === $occ->name || old('profession') === $occ->name) ? 'selected' : '' }}>{{ $occ->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label">Company / Employer</label>
                    <input type="text" name="company" value="{{ old('company', $profile?->company) }}" class="form-input" placeholder="Organization name">
                </div>
                <div>
                    <label class="form-label">Job Title / Designation</label>
                    <input type="text" name="job_title" value="{{ old('job_title', $profile?->job_title) }}" class="form-input" placeholder="e.g. Senior Software Engineer">
                </div>
                <div>
                    <label class="form-label">Annual Income</label>
                    <select name="annual_income" class="form-input">
                        <option value="">Select Income Range</option>
                        @foreach($incomeRanges as $inc)
                        <option value="{{ $inc->name }}" {{ ($profile?->annual_income === $inc->name || old('annual_income') === $inc->name) ? 'selected' : '' }}>{{ $inc->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label">Working Status</label>
                    <select name="work_status" class="form-input">
                        <option value="">Select Working Status</option>
                        @foreach(['Private Sector', 'Government / PSU', 'Business / Self Employed', 'Civil Services', 'Defence', 'Not Working'] as $ws)
                        <option value="{{ $ws }}" {{ ($profile?->work_status === $ws || old('work_status') === $ws) ? 'selected' : '' }}>{{ $ws }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="mt-6 flex justify-end">
                <button type="submit" class="save-btn">Save Education & Career</button>
            </div>
        </form>
    </div>

    {{-- ── Tab: Family Details ──────────────────────────────────────────── --}}
    <div id="tab-family" class="tab-panel bg-white rounded-3xl border border-gold/10 p-6 sm:p-8 shadow-sm">
        <div class="flex items-center justify-between pb-4 mb-6 border-b border-gray-100">
            <div>
                <h2 class="font-serif text-xl font-bold text-darkgray">Family Details</h2>
                <p class="text-xs text-gray-400 mt-0.5">Share information about your family structure, parents, and values</p>
            </div>
            <span class="text-xs font-semibold text-maroon bg-maroon/10 px-3 py-1 rounded-full">Family Profile</span>
        </div>

        <form method="POST" action="{{ route('profile.update.family') }}">
            @csrf @method('PATCH')
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                <div>
                    <label class="form-label">Family Type</label>
                    <select name="family_type" class="form-input">
                        <option value="">Select Family Type</option>
                        @foreach($familyTypes as $ft)
                        <option value="{{ $ft->name }}" {{ (strtolower($family?->family_type ?? '') === strtolower($ft->name) || old('family_type') === $ft->name) ? 'selected' : '' }}>{{ $ft->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label">Family Values</label>
                    <select name="family_values" class="form-input">
                        <option value="">Select Family Values</option>
                        @foreach($familyValues as $fv)
                        <option value="{{ $fv->name }}" {{ (strtolower($family?->family_values ?? '') === strtolower($fv->name) || old('family_values') === $fv->name) ? 'selected' : '' }}>{{ $fv->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label">Family Status</label>
                    <select name="family_status" class="form-input">
                        <option value="">Select Family Status</option>
                        @foreach($familyStatuses as $fs)
                        <option value="{{ $fs->name }}" {{ (strtolower($family?->family_status ?? '') === strtolower($fs->name) || old('family_status') === $fs->name) ? 'selected' : '' }}>{{ $fs->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="form-label">Father's Name</label>
                    <input type="text" name="father_name" value="{{ old('father_name', $family?->father_name) }}" class="form-input" placeholder="Father's full name">
                </div>
                <div>
                    <label class="form-label">Father's Occupation</label>
                    <input type="text" name="father_occupation" value="{{ old('father_occupation', $family?->father_occupation) }}" class="form-input" placeholder="e.g. Business, Retired, Engineer">
                </div>
                <div>
                    <label class="form-label">Mother's Name</label>
                    <input type="text" name="mother_name" value="{{ old('mother_name', $family?->mother_name) }}" class="form-input" placeholder="Mother's full name">
                </div>
                <div>
                    <label class="form-label">Mother's Occupation</label>
                    <input type="text" name="mother_occupation" value="{{ old('mother_occupation', $family?->mother_occupation) }}" class="form-input" placeholder="e.g. Homemaker, Teacher, Doctor">
                </div>
                <div>
                    <label class="form-label">Brothers</label>
                    <select name="brothers_count" class="form-input">
                        @foreach(range(0,5) as $n)
                        <option value="{{ $n }}" {{ ($family?->brothers_count ?? 0) == $n ? 'selected' : '' }}>{{ $n }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label">Sisters</label>
                    <select name="sisters_count" class="form-input">
                        @foreach(range(0,5) as $n)
                        <option value="{{ $n }}" {{ ($family?->sisters_count ?? 0) == $n ? 'selected' : '' }}>{{ $n }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label">Current Family Location</label>
                    <input type="text" name="family_location" value="{{ old('family_location', $family?->family_location) }}" class="form-input" placeholder="City where family currently lives">
                </div>
                <div>
                    <label class="form-label">Native Place / Hometown</label>
                    <input type="text" name="native_place" value="{{ old('native_place', $family?->native_place) }}" class="form-input" placeholder="Ancestral origin or native city">
                </div>
            </div>
            <div class="mt-6">
                <label class="form-label">About Family</label>
                <textarea name="family_about" rows="3" class="form-input" placeholder="Describe your family background, tradition, atmosphere, and lifestyle...">{{ old('family_about', $family?->family_about) }}</textarea>
            </div>
            <div class="mt-6 flex justify-end">
                <button type="submit" class="save-btn">Save Family Details</button>
            </div>
        </form>
    </div>

    {{-- ── Tab: Horoscope Details ────────────────────────────────────────── --}}
    <div id="tab-horoscope" class="tab-panel bg-white rounded-3xl border border-gold/10 p-6 sm:p-8 shadow-sm">
        <div class="flex items-center justify-between pb-4 mb-6 border-b border-gray-100">
            <div>
                <h2 class="font-serif text-xl font-bold text-darkgray">Horoscope & Kundli Details</h2>
                <p class="text-xs text-gray-400 mt-0.5">Optional astrological details for Kundli matching</p>
            </div>
            <span class="text-xs font-semibold text-gold bg-gold/10 px-3 py-1 rounded-full">Astrology</span>
        </div>

        <form method="POST" action="{{ route('profile.update.horoscope') }}">
            @csrf @method('PATCH')
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                <div>
                    <label class="form-label">Rashi / Moon Sign</label>
                    <select name="rashi" class="form-input">
                        <option value="">Select Rashi</option>
                        @foreach(['Mesh (Aries)', 'Vrishabh (Taurus)', 'Mithun (Gemini)', 'Kark (Cancer)', 'Simha (Leo)', 'Kanya (Virgo)', 'Tula (Libra)', 'Vrishchik (Scorpio)', 'Dhanu (Sagittarius)', 'Makar (Capricorn)', 'Kumbh (Aquarius)', 'Meen (Pisces)'] as $r)
                        <option value="{{ $r }}" {{ ($horoscope?->rashi === $r || old('rashi') === $r) ? 'selected' : '' }}>{{ $r }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label">Nakshatra</label>
                    <input type="text" name="nakshatra" value="{{ old('nakshatra', $horoscope?->nakshatra) }}" class="form-input" placeholder="e.g. Ashwini, Rohini">
                </div>
                <div>
                    <label class="form-label">Manglik Status</label>
                    <select name="manglik" class="form-input">
                        <option value="">Select Status</option>
                        <option value="No" {{ ($horoscope?->manglik === 'No' || old('manglik') === 'No') ? 'selected' : '' }}>No (Non-Manglik)</option>
                        <option value="Yes" {{ ($horoscope?->manglik === 'Yes' || old('manglik') === 'Yes') ? 'selected' : '' }}>Yes (Manglik)</option>
                        <option value="Partial / Anshik" {{ ($horoscope?->manglik === 'Partial / Anshik' || old('manglik') === 'Partial / Anshik') ? 'selected' : '' }}>Partial / Anshik</option>
                        <option value="Don't Know" {{ ($horoscope?->manglik === "Don't Know" || old('manglik') === "Don't Know") ? 'selected' : '' }}>Don't Know</option>
                    </select>
                </div>
                <div>
                    <label class="form-label">Gotra</label>
                    <input type="text" name="gotra" value="{{ old('gotra', $horoscope?->gotra) }}" class="form-input" placeholder="Your Gotra">
                </div>
                <div>
                    <label class="form-label">Time of Birth</label>
                    <input type="text" name="birth_time" value="{{ old('birth_time', $horoscope?->birth_time) }}" class="form-input" placeholder="e.g. 10:30 AM">
                </div>
                <div>
                    <label class="form-label">Place of Birth</label>
                    <input type="text" name="birth_place" value="{{ old('birth_place', $horoscope?->birth_place) }}" class="form-input" placeholder="e.g. New Delhi, India">
                </div>
            </div>
            <div class="mt-6 flex justify-end">
                <button type="submit" class="save-btn">Save Horoscope Details</button>
            </div>
        </form>
    </div>

    {{-- ── Tab: Partner Preferences ────────────────────────────────────── --}}
    <div id="tab-preferences" class="tab-panel bg-white rounded-3xl border border-gold/10 p-6 sm:p-8 shadow-sm">
        <div class="flex items-center justify-between pb-4 mb-6 border-b border-gray-100">
            <div>
                <h2 class="font-serif text-xl font-bold text-darkgray">Partner Preferences</h2>
                <p class="text-xs text-gray-400 mt-0.5">Specify criteria for compatible matchmaking</p>
            </div>
            <span class="text-xs font-semibold text-maroon bg-maroon/10 px-3 py-1 rounded-full">Match Criteria</span>
        </div>

        <form method="POST" action="{{ route('profile.update.preferences') }}">
            @csrf @method('PATCH')
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                <div>
                    <label class="form-label">Age From</label>
                    <select name="age_from" class="form-input">
                        @foreach(range(18, 60) as $age)
                        <option value="{{ $age }}" {{ ($pref?->age_from ?? 21) == $age ? 'selected' : '' }}>{{ $age }} years</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label">Age To</label>
                    <select name="age_to" class="form-input">
                        @foreach(range(18, 65) as $age)
                        <option value="{{ $age }}" {{ ($pref?->age_to ?? 35) == $age ? 'selected' : '' }}>{{ $age }} years</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label">Religion</label>
                    @php $savedRel = is_array($pref?->religion) ? ($pref->religion[0] ?? '') : ($pref?->religion ?? ''); @endphp
                    <select name="religion" class="form-input">
                        <option value="">Any Religion</option>
                        @foreach($religions as $r)
                        <option value="{{ $r->name }}" {{ ($savedRel === $r->name || old('religion') === $r->name) ? 'selected' : '' }}>{{ $r->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="form-label">Education Preference</label>
                    @php $savedEdu = is_array($pref?->education) ? ($pref->education[0] ?? '') : ($pref?->education ?? ''); @endphp
                    <select name="education" class="form-input">
                        <option value="">Any Education</option>
                        @foreach($qualifications as $e)
                        <option value="{{ $e->name }}" {{ ($savedEdu === $e->name || old('education') === $e->name) ? 'selected' : '' }}>{{ $e->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label">Annual Income Preference</label>
                    <select name="annual_income" class="form-input">
                        <option value="">Any Income Range</option>
                        @foreach($incomeRanges as $inc)
                        <option value="{{ $inc->name }}" {{ ($pref?->annual_income === $inc->name || old('annual_income') === $inc->name) ? 'selected' : '' }}>{{ $inc->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label">Preferred State</label>
                    <input type="text" name="state" value="{{ old('state', $pref?->state) }}" class="form-input" placeholder="Any state preference">
                </div>
                <div>
                    <label class="form-label">Preferred Country</label>
                    <input type="text" name="country" value="{{ old('country', $pref?->country ?? 'India') }}" class="form-input">
                </div>
                <div>
                    <label class="form-label">Diet Preference</label>
                    <select name="diet" class="form-input">
                        <option value="">No Preference</option>
                        @foreach($dietTypes as $d)
                        <option value="{{ $d->name }}" {{ ($pref?->diet === $d->name || old('diet') === $d->name) ? 'selected' : '' }}>{{ $d->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="mt-6 flex flex-wrap gap-6 p-4 bg-gray-50 rounded-2xl border border-gray-100">
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="with_photo_only" value="1" {{ ($pref?->with_photo_only ?? true) ? 'checked' : '' }}
                           class="w-4 h-4 rounded accent-maroon">
                    <span class="text-sm font-medium text-darkgray">Show profiles with photo only</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="verified_only" value="1" {{ $pref?->verified_only ? 'checked' : '' }}
                           class="w-4 h-4 rounded accent-maroon">
                    <span class="text-sm font-medium text-darkgray">Show verified profiles only</span>
                </label>
            </div>

            <div class="mt-6">
                <label class="form-label">About Ideal Match</label>
                <textarea name="about_match" rows="3" class="form-input" placeholder="Describe the qualities, values, and lifestyle you desire in your life partner...">{{ old('about_match', $pref?->about_match) }}</textarea>
            </div>

            <div class="mt-6 flex justify-end">
                <button type="submit" class="save-btn">Save Preferences</button>
            </div>
        </form>
    </div>

    {{-- ── Tab: Account Settings (Deactivation & Permanent Deletion) ───────────── --}}
    <div id="tab-account" class="tab-panel bg-white rounded-3xl border border-gold/10 p-6 sm:p-8 shadow-sm space-y-6">
        <div class="flex items-center justify-between pb-4 border-b border-gray-100">
            <div>
                <h2 class="font-serif text-xl font-bold text-darkgray">Account Settings & Lifecycle</h2>
                <p class="text-xs text-gray-400 mt-0.5">Manage temporary account deactivation or permanent deletion</p>
            </div>
            <span class="text-xs font-semibold text-maroon bg-maroon/10 px-3 py-1 rounded-full">Account Control</span>
        </div>

        {{-- Temporarily Deactivate Account --}}
        <div class="p-5 rounded-2xl border border-amber-200 bg-amber-50/50 space-y-3">
            <h3 class="font-bold text-base text-darkgray">Temporarily Deactivate Account</h3>
            <p class="text-xs text-gray-600 leading-relaxed">
                Hide your profile from search results and pause all profile interactions. Your profile details, photos, partner preferences, and User ID remain safely preserved and can be reactivated anytime after OTP verification.
            </p>
            <form method="POST" action="{{ route('profile.account.deactivate') }}" onsubmit="return confirm('Temporarily deactivate your account now? You will be signed out and can reactivate anytime by verifying an OTP.');" class="space-y-3">
                @csrf
                <input type="text" name="reason" maxlength="500" placeholder="Optional reason for temporary deactivation" class="form-input bg-white">
                <button type="submit" class="px-4 py-2.5 rounded-xl bg-amber-600 text-white text-xs font-bold hover:bg-amber-700 transition">
                    Temporarily Deactivate Account
                </button>
            </form>
        </div>

        {{-- Permanently Delete Account --}}
        <div class="p-5 rounded-2xl border border-red-200 bg-red-50/40 space-y-4">
            <div>
                <h3 class="font-bold text-base text-red-700">Permanently Delete Account</h3>
                <p class="text-xs text-gray-700 mt-1 leading-relaxed">
                    Permanent deletion removes your profile information, profile photos, partner preferences, family details, interests and favorites, access to previous conversations, and remaining membership benefits.
                </p>
                <p class="text-xs font-semibold text-red-700 mt-2">
                    Once your account is permanently deleted, it cannot be restored. You can create a new account using the same mobile number after deletion is completed.
                </p>
            </div>

            <div class="space-y-3">
                <div>
                    <label class="form-label">Deletion Reason (Optional)</label>
                    <select id="webDeleteReasonCode" class="form-input bg-white">
                        <option value="">Select a reason (optional)</option>
                        @foreach(\App\Models\AccountDeletionLog::REASON_OPTIONS as $code => $label)
                            <option value="{{ $code }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <input type="text" id="webDeleteReasonText" maxlength="500" placeholder="Additional feedback (optional)" class="form-input bg-white">

                <div class="flex flex-wrap items-center gap-3">
                    <button type="button" id="webBtnSendDeleteOtp" class="px-4 py-2.5 rounded-xl bg-maroon text-white text-xs font-bold hover:opacity-90 transition">
                        Send Deletion Verification OTP
                    </button>
                    <span id="webDeleteOtpStatus" class="text-xs text-gray-600"></span>
                </div>

                <div id="webDeleteConfirmSection" class="hidden space-y-3 pt-2 border-t border-red-200">
                    <div>
                        <label class="form-label">Enter 6-Digit Deletion OTP <span class="text-red-500">*</span></label>
                        <input type="text" id="webDeleteOtpCode" maxlength="6" inputmode="numeric" placeholder="6-digit OTP" class="form-input bg-white font-mono tracking-widest">
                    </div>
                    <label class="flex items-start gap-2 text-xs text-gray-700 cursor-pointer">
                        <input type="checkbox" id="webDeleteFinalConfirm" class="mt-0.5 accent-red-600">
                        <span>I understand that my account and personal data will be permanently deleted and cannot be restored.</span>
                    </label>
                    <button type="button" id="webBtnConfirmDelete" class="px-4 py-2.5 rounded-xl bg-red-600 text-white text-xs font-bold hover:bg-red-700 transition">
                        Confirm Permanent Deletion
                    </button>
                </div>
            </div>
        </div>
    </div>

</div>
@endsection

@section('scripts')
<script>
    // ─── Tab Switching with URL Hash & Session Persistence ─────────
    function showTab(id) {
        document.querySelectorAll('.tab-panel').forEach(p => p.classList.remove('active'));
        document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));

        const targetPanel = document.getElementById('tab-' + id);
        const targetBtn = document.getElementById('tab-btn-' + id);
        if (targetPanel && targetBtn) {
            targetPanel.classList.add('active');
            targetBtn.classList.add('active');
            window.location.hash = id;
        }
    }

    // Determine default tab on load
    document.addEventListener('DOMContentLoaded', function() {
        let initialTab = 'basic';
        const sessionTab = "{{ session('tab') }}";
        const hashTab = window.location.hash ? window.location.hash.substring(1) : '';

        if (sessionTab && document.getElementById('tab-' + sessionTab)) {
            initialTab = sessionTab;
        } else if (hashTab && document.getElementById('tab-' + hashTab)) {
            initialTab = hashTab;
        } else if (@json($errors->any())) {
            initialTab = 'basic';
        }

        showTab(initialTab);
    });

    // ─── Hero Profile Photo Instant Upload / Preview ─────────────
    let selectedHeroFile = null;

    function handleHeroPhotoSelect(input) {
        if (!input.files || !input.files[0]) return;

        const file = input.files[0];
        if (file.size > 5 * 1024 * 1024) {
            alert('Please select an image smaller than 5MB.');
            input.value = '';
            return;
        }

        selectedHeroFile = file;
        const reader = new FileReader();
        reader.onload = function(e) {
            const dataUrl = e.target.result;
            // Update preview elements
            document.getElementById('heroAvatarImg').src = dataUrl;
            document.getElementById('photoBarThumb').src = dataUrl;
            document.getElementById('photoBarFilename').textContent = file.name;
            document.getElementById('photoPreviewBar').classList.remove('hidden');
        };
        reader.readAsDataURL(file);
    }

    function cancelHeroPhoto() {
        const input = document.getElementById('heroPhotoInput');
        if (input) input.value = '';
        selectedHeroFile = null;
        document.getElementById('photoPreviewBar').classList.add('hidden');
        // Restore original image
        document.getElementById('heroAvatarImg').src = "{{ $user->photo_url }}";
    }

    function submitHeroPhoto() {
        if (!selectedHeroFile) {
            alert('Please choose an image file first.');
            return;
        }

        const btn = document.getElementById('confirmUploadBtn');
        const btnText = document.getElementById('confirmUploadBtnText');
        const spinner = document.getElementById('confirmUploadSpinner');

        btn.disabled = true;
        btnText.textContent = 'Uploading...';
        spinner.classList.remove('hidden');

        const formData = new FormData();
        formData.append('profile_photo', selectedHeroFile);
        formData.append('_token', '{{ csrf_token() }}');

        fetch("{{ route('profile.photo.update') }}", {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Update avatar everywhere
                if (data.photo_url) {
                    document.getElementById('heroAvatarImg').src = data.photo_url;
                    const sidebarAvatar = document.getElementById('sidebarUserAvatar');
                    if (sidebarAvatar) sidebarAvatar.src = data.photo_url;
                }
                document.getElementById('photoPreviewBar').classList.add('hidden');
                alert('Success: ' + (data.message || 'Profile picture updated successfully!'));
                window.location.reload();
            } else {
                alert('Upload error: ' + (data.message || 'Could not update profile photo.'));
                cancelHeroPhoto();
            }
        })
        .catch(err => {
            console.error(err);
            // Fallback: Submit traditional form
            document.getElementById('heroPhotoForm').submit();
        })
        .finally(() => {
            btn.disabled = false;
            btnText.textContent = 'Upload & Save';
            spinner.classList.add('hidden');
        });
    }

    // ─── Gallery Tab Photo Preview ───────────────────────────────
    function previewGalleryPhoto(input) {
        if (input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = function(e) {
                document.getElementById('galleryPhotoPreview').src = e.target.result;
                document.getElementById('galleryPreviewContainer').classList.remove('hidden');
            };
            reader.readAsDataURL(input.files[0]);
        }
    }

    // ─── Religion Wise Community Filter ──────────────────────────
    @php
        $communitiesListJson = $communities->map(function($c) {
            return [
                'id' => $c->id,
                'name' => $c->name,
                'religion' => $c->religion ? $c->religion->name : ''
            ];
        });
    @endphp
    const profileCommunitiesData = @json($communitiesListJson);

    function updateProfileCommunities() {
        const religionSelect = document.getElementById('profileReligion');
        const communitySelect = document.getElementById('profileCommunity');
        if (!religionSelect || !communitySelect) return;

        const selectedReligion = religionSelect.value;
        const savedValue = communitySelect.getAttribute('data-selected') || "{{ old('community_id', $profile?->community_id) }}";

        communitySelect.innerHTML = '';

        const optDefault = document.createElement('option');
        optDefault.value = '';
        optDefault.textContent = selectedReligion ? 'Select Community' : 'Select Religion First';
        communitySelect.appendChild(optDefault);

        if (!selectedReligion) return;

        const filtered = profileCommunitiesData.filter(c => 
            c.religion && c.religion.toLowerCase() === selectedReligion.toLowerCase()
        );

        const listToRender = filtered.length > 0 ? filtered : profileCommunitiesData;

        listToRender.forEach(c => {
            const opt = document.createElement('option');
            opt.value = c.id;
            opt.textContent = c.name;
            if (String(c.id) === String(savedValue)) {
                opt.selected = true;
            }
            communitySelect.appendChild(opt);
        });
    }

    const relEl = document.getElementById('profileReligion');
    if (relEl) {
        relEl.addEventListener('change', function() {
            const comm = document.getElementById('profileCommunity');
            if (comm) comm.removeAttribute('data-selected');
            updateProfileCommunities();
        });
    }

    document.addEventListener('DOMContentLoaded', updateProfileCommunities);

    // ─── Web Permanent Account Deletion Flow ────────────────────
    (function () {
        const btnSend = document.getElementById('webBtnSendDeleteOtp');
        const btnConfirm = document.getElementById('webBtnConfirmDelete');
        const statusEl = document.getElementById('webDeleteOtpStatus');
        const confirmSection = document.getElementById('webDeleteConfirmSection');
        const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
        let deleteChallengeId = null;

        if (btnSend) {
            btnSend.addEventListener('click', async function () {
                btnSend.disabled = true;
                statusEl.textContent = 'Sending OTP...';
                try {
                    const res = await fetch("{{ route('profile.account.delete.send-otp') }}", {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                        body: JSON.stringify({})
                    });
                    const data = await res.json();
                    if (!res.ok || !data.success) {
                        statusEl.textContent = data.message || 'Failed to send deletion OTP.';
                        btnSend.disabled = false;
                        return;
                    }
                    deleteChallengeId = data.challenge_id || null;
                    statusEl.textContent = data.message;
                    confirmSection.classList.remove('hidden');
                } catch (e) {
                    statusEl.textContent = 'Network error sending OTP.';
                    btnSend.disabled = false;
                }
            });
        }

        if (btnConfirm) {
            btnConfirm.addEventListener('click', async function () {
                const otp = document.getElementById('webDeleteOtpCode')?.value?.trim() || '';
                const checked = document.getElementById('webDeleteFinalConfirm')?.checked;
                const reasonCode = document.getElementById('webDeleteReasonCode')?.value || '';
                const reasonText = document.getElementById('webDeleteReasonText')?.value?.trim() || '';

                if (otp.length !== 6) {
                    statusEl.textContent = 'Please enter the 6-digit verification OTP.';
                    return;
                }
                if (!checked) {
                    statusEl.textContent = 'Please check the final confirmation box before deleting your account.';
                    return;
                }

                btnConfirm.disabled = true;
                statusEl.textContent = 'Deleting account permanently...';
                try {
                    const res = await fetch("{{ route('profile.account.delete') }}", {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                        body: JSON.stringify({
                            otp: otp,
                            challenge_id: deleteChallengeId,
                            confirm: true,
                            reason_code: reasonCode || null,
                            reason: reasonText || null
                        })
                    });
                    const data = await res.json();
                    if (!res.ok || !data.success) {
                        statusEl.textContent = data.message || 'Deletion failed.';
                        btnConfirm.disabled = false;
                        return;
                    }
                    statusEl.textContent = data.message;
                    setTimeout(() => {
                        window.location.href = data.redirect_url || "{{ route('login') }}";
                    }, 500);
                } catch (e) {
                    statusEl.textContent = 'Network error while deleting account.';
                    btnConfirm.disabled = false;
                }
            });
        }
    })();
</script>
@endsection
