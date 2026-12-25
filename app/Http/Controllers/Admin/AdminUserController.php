<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\AdminNote;
use App\Models\Profile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Activity;
use Illuminate\Validation\Rule;
use App\Enums\UserStatus;

class AdminUserController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax() || $request->wantsJson() || $request->has('draw')) {
            $query = User::with(['profile']);

            // Role Filter (default: all users)
            if ($request->filled('role') && $request->role !== 'all') {
                $query->where('role', $request->role);
            }

            // Advanced Filtering
            if ($request->filled('status') && $request->status !== 'all') {
                $query->where('status', $request->status);
            }
            if ($request->filled('gender') && $request->gender !== 'all') {
                $query->where('gender', $request->gender);
            }
            if ($request->filled('is_fake') && $request->is_fake !== '') {
                $query->where('is_fake', $request->is_fake);
            }
            if ($request->filled('verification')) {
                if ($request->verification === 'verified') $query->where('is_verified_profile', true);
                if ($request->verification === 'unverified') $query->where('is_verified_profile', false);
            }
            if ($request->filled('religion')) {
                $query->whereHas('profile', function($q) use ($request) {
                    $q->where('religion', $request->religion);
                });
            }
            if ($request->filled('marital_status')) {
                $query->whereHas('profile', function($q) use ($request) {
                    $q->where('marital_status', $request->marital_status);
                });
            }
            
            // Age filter
            if ($request->filled('min_age') || $request->filled('max_age')) {
                $minAge = $request->min_age ?? 18;
                $maxAge = $request->max_age ?? 100;
                $query->whereHas('profile', function($q) use ($minAge, $maxAge) {
                    $q->whereBetween('date_of_birth', [
                        now()->subYears($maxAge)->format('Y-m-d'),
                        now()->subYears($minAge)->format('Y-m-d')
                    ]);
                });
            }

            // Date Range Filter
            if ($request->filled('start_date') && $request->filled('end_date')) {
                $query->whereBetween('created_at', [
                    $request->start_date . ' 00:00:00',
                    $request->end_date . ' 23:59:59'
                ]);
            }

            return DataTables::of($query)
                ->addColumn('checkbox', function($row){
                    return '<input type="checkbox" class="user-checkbox rounded border-gray-300 text-maroon shadow-sm focus:border-maroon focus:ring focus:ring-maroon focus:ring-opacity-50" value="'.$row->id.'">';
                })
                ->addColumn('user', function($row){
                    $nameEscaped = e($row->name);
                    $profileIdEscaped = e($row->profile_id);
                    $photoUrlEscaped = e($row->photo_url);

                    $imgHtml = $row->profile_photo 
                        ? '<img src="'.$photoUrlEscaped.'" class="w-8 h-8 rounded-full object-cover">'
                        : '<div class="w-8 h-8 rounded-full bg-gray-100 flex items-center justify-center text-gray-400 shadow-sm border border-gray-200"><svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/></svg></div>';
                    
                    $fakeBadge = $row->is_fake ? '<span class="ml-1.5 px-2 py-0.5 bg-red-100 text-red-700 text-xs rounded-full">Fake</span>' : '';
                    $verifyBadge = $row->is_verified_profile ? '<svg class="w-3.5 h-3.5 text-gold inline ml-1" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"/></svg>' : '';
                    $roleBadge = ($row->role && $row->role !== 'user') 
                        ? '<span class="ml-1.5 px-2 py-0.5 bg-purple-100 text-purple-700 text-[11px] font-bold rounded-full uppercase">'.e($row->role).'</span>' 
                        : '';
                    
                    return '
                    <div class="flex items-center gap-2.5">
                        '.$imgHtml.'
                        <div>
                            <div class="font-bold text-gray-800 flex items-center text-sm flex-wrap gap-1">
                                <a href="'.route('admin.users.show', $row->id).'" class="hover:text-maroon transition-colors">'.$nameEscaped.'</a>
                                '.$verifyBadge.'
                                '.$fakeBadge.'
                                '.$roleBadge.'
                            </div>
                            <div class="text-xs text-gray-500">ID: '.$profileIdEscaped.'</div>
                        </div>
                    </div>';
                })
                ->addColumn('contact', function($row){
                    $emailEscaped = e($row->email);
                    $phoneEscaped = e($row->phone ?? 'No Phone');
                    return '<div class="text-sm">'.$emailEscaped.'</div><div class="text-xs text-gray-500">'.$phoneEscaped.'</div>';
                })
                ->addColumn('status', function($row){
                    $colors = [
                        'active'               => 'bg-green-100 text-green-700',
                        'incomplete'           => 'bg-blue-100 text-blue-700',
                        'pending_verification' => 'bg-blue-100 text-blue-700',
                        'deactivated'          => 'bg-amber-100 text-amber-800',
                        'deletion_pending'     => 'bg-orange-100 text-orange-800',
                        'deleted'              => 'bg-gray-200 text-gray-700',
                        'suspended'            => 'bg-yellow-100 text-yellow-800',
                        'blocked'              => 'bg-red-100 text-red-700',
                    ];
                    $rawStatus = is_string($row->status) ? $row->status : ($row->status?->value ?? 'active');
                    $statusEscaped = e($rawStatus);
                    $color = $colors[$rawStatus] ?? 'bg-gray-100 text-gray-700';
                    return '<span class="px-2.5 py-1 text-xs font-semibold rounded-full '.$color.'">'.ucfirst(str_replace('_', ' ', $statusEscaped)).'</span>';
                })
                ->addColumn('joined', function($row){
                    return $row->created_at ? $row->created_at->format('M d, Y') : '';
                })
                ->addColumn('action', function($row){
                    return '
                    <div class="flex items-center gap-2">
                        <a href="'.route('admin.users.show', $row->id).'" class="p-1.5 text-gray-500 hover:text-maroon transition-colors" title="View Details">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                        </a>
                        <a href="'.route('admin.users.edit', $row->id).'" class="p-1.5 text-gray-500 hover:text-blue-600 transition-colors" title="Edit Profile">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        </a>
                    </div>';
                })
                ->rawColumns(['checkbox', 'user', 'contact', 'status', 'action'])
                ->make(true);
        }

        $fallbackQuery = User::with(['profile']);
        if ($request->filled('role') && $request->role !== 'all') {
            $fallbackQuery->where('role', $request->role);
        }
        if ($request->filled('status') && $request->status !== 'all') {
            $fallbackQuery->where('status', $request->status);
        }
        if ($request->filled('gender') && $request->gender !== 'all') {
            $fallbackQuery->where('gender', $request->gender);
        }
        if ($request->filled('search')) {
            $s = trim($request->search);
            $fallbackQuery->where(function($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                  ->orWhere('email', 'like', "%{$s}%")
                  ->orWhere('profile_id', 'like', "%{$s}%")
                  ->orWhere('phone', 'like', "%{$s}%");
            });
        }

        $users = $fallbackQuery->latest()->paginate(20)->withQueryString();

        return view('admin.users.index', compact('users'));
    }

    public function create()
    {
        $religions = \App\Models\Religion::where('is_active', true)->get();
        $communities = \App\Models\Community::where('is_active', true)->get();
        $maritalStatuses = \App\Models\MaritalStatus::where('is_active', true)->get();
        $educationFields = \App\Models\EducationField::where('is_active', true)->get();
        $occupations = \App\Models\Occupation::where('is_active', true)->get();
        $countries = \App\Models\Country::where('is_active', true)->get();
        $states = \App\Models\State::where('is_active', true)->get();
        $cities = \App\Models\City::where('is_active', true)->get();
        $dietTypes = \App\Models\DietType::where('is_active', true)->get();
        $motherTongues = \App\Models\MotherTongue::where('is_active', true)->get();
        $incomeRanges = \App\Models\IncomeRange::where('is_active', true)->get();
        $heights = \App\Models\Height::where('is_active', true)->get();
        $weights = \App\Models\Weight::where('is_active', true)->get();
        $bodyTypes = \App\Models\BodyType::where('is_active', true)->get();
        $skinTones = \App\Models\SkinTone::where('is_active', true)->get();
        $familyTypes = \App\Models\FamilyType::where('is_active', true)->get();
        $familyValues = \App\Models\FamilyValue::where('is_active', true)->get();
        $familyStatuses = \App\Models\FamilyStatus::where('is_active', true)->get();
        $employmentTypes = \App\Models\EmploymentType::where('is_active', true)->get();

        return view('admin.users.create', compact('religions', 'communities', 'maritalStatuses', 'educationFields', 'occupations', 'countries', 'states', 'cities', 'dietTypes', 'motherTongues', 'incomeRanges', 'heights', 'weights', 'bodyTypes', 'skinTones', 'familyTypes', 'familyValues', 'familyStatuses', 'employmentTypes'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'phone' => 'nullable|string|max:20',
            'gender' => 'required|in:male,female',
            'password' => 'required|string|min:8',
            'status' => 'required|string',
            // Profile fields validation
            'date_of_birth' => 'nullable|date',
            'religion' => 'nullable|string',
            'community_id' => ['nullable', 'exists:communities,id', new \App\Rules\CommunityBelongsToReligion($request->input('religion'))],
            'marital_status' => 'nullable|string',
            'education_level' => 'nullable|string',
            'profession' => 'nullable|string',
            'annual_income' => 'nullable|string',
            'city' => 'nullable|string',
            'state' => 'nullable|string',
            'country' => 'nullable|string',
            'diet' => 'nullable|string',
            'bio' => 'nullable|string'
        ]);

        DB::beginTransaction();
        try {
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'phone' => $request->phone,
                'gender' => $request->gender,
                'password' => Hash::make($request->password),
                'status' => $request->status,
                'is_active' => true,
                'is_verified_profile' => true,
                'role' => 'user'
            ]);

            Profile::create([
                'user_id' => $user->id,
                'date_of_birth' => $request->date_of_birth,
                'religion' => $request->religion,
                'community_id' => $request->community_id,
                'marital_status' => $request->marital_status ?? 'never_married',
                'mother_tongue' => $request->mother_tongue,
                'height' => $request->height,
                'weight' => $request->weight,
                'body_type' => $request->body_type,
                'complexion' => $request->complexion,
                'education_level' => $request->education_level,
                'education_field' => $request->education_field,
                'profession' => $request->profession,
                'annual_income' => $request->annual_income,
                'employed_in_govt' => $request->employed_in_govt == 'yes' ? 1 : 0,
                'city' => $request->city,
                'state' => $request->state,
                'country' => $request->country ?? 'India',
                'diet' => $request->diet,
                'bio' => $request->bio
            ]);
            
            \App\Models\FamilyDetail::create([
                'user_id' => $user->id,
                'family_type' => $request->family_type,
                'family_values' => $request->family_values,
                'father_name' => $request->father_name,
                'father_occupation' => $request->father_occupation,
                'mother_name' => $request->mother_name,
                'mother_occupation' => $request->mother_occupation,
                'brothers_count' => $request->brothers_count ?? 0,
                'married_brothers' => $request->married_brothers ?? 0,
                'sisters_count' => $request->sisters_count ?? 0,
                'married_sisters' => $request->married_sisters ?? 0,
                'native_place' => $request->native_place,
                'family_about' => $request->family_about
            ]);
            
            $mediaService = app(\App\Services\MediaSecurityService::class);

            // Handle Profile Photo
            if ($request->hasFile('profile_photo')) {
                $relativePath = $mediaService->sanitizeAndStorePhoto($request->file('profile_photo'), $user->id);
                if ($relativePath) {
                    $user->profile_photo = $relativePath;
                    $user->save();
                }
            }

            // Handle Gallery Images
            if ($request->hasFile('gallery_images')) {
                foreach ($request->file('gallery_images') as $index => $image) {
                    $relativePath = $mediaService->sanitizeAndStorePhoto($image, $user->id);
                    if ($relativePath) {
                        \App\Models\Photo::create([
                            'user_id' => $user->id,
                            'path' => $relativePath,
                            'original_name' => preg_replace('/[^a-zA-Z0-9._-]/', '', $image->getClientOriginalName()),
                            'is_primary' => false,
                            'is_approved' => true,
                            'sort_order' => $index
                        ]);
                    }
                }
            }
            
            activity()->performedOn($user)->causedBy(auth()->user())->log("Created new user account with profile");
            
            DB::commit();
            \App\Services\NewMemberNotificationService::dispatchForNewUser($user);
            return redirect()->route('admin.users.show', $user->id)->with('success', 'User created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Error creating user: ' . $e->getMessage())->withInput();
        }
    }

    public function edit(int $id)
    {
        $user = User::with(['profile', 'familyDetail'])->findOrFail($id);
        
        $religions = \App\Models\Religion::where('is_active', true)->get();
        $communities = \App\Models\Community::where('is_active', true)->get();
        $maritalStatuses = \App\Models\MaritalStatus::where('is_active', true)->get();
        $educationFields = \App\Models\EducationField::where('is_active', true)->get();
        $occupations = \App\Models\Occupation::where('is_active', true)->get();
        $countries = \App\Models\Country::where('is_active', true)->get();
        $states = \App\Models\State::where('is_active', true)->get();
        $cities = \App\Models\City::where('is_active', true)->get();
        $dietTypes = \App\Models\DietType::where('is_active', true)->get();
        $motherTongues = \App\Models\MotherTongue::where('is_active', true)->get();
        $incomeRanges = \App\Models\IncomeRange::where('is_active', true)->get();
        $heights = \App\Models\Height::where('is_active', true)->get();
        $weights = \App\Models\Weight::where('is_active', true)->get();
        $bodyTypes = \App\Models\BodyType::where('is_active', true)->get();
        $skinTones = \App\Models\SkinTone::where('is_active', true)->get();
        $familyTypes = \App\Models\FamilyType::where('is_active', true)->get();
        $familyValues = \App\Models\FamilyValue::where('is_active', true)->get();
        $familyStatuses = \App\Models\FamilyStatus::where('is_active', true)->get();
        $employmentTypes = \App\Models\EmploymentType::where('is_active', true)->get();

        return view('admin.users.edit', compact('user', 'religions', 'communities', 'maritalStatuses', 'educationFields', 'occupations', 'countries', 'states', 'cities', 'dietTypes', 'motherTongues', 'incomeRanges', 'heights', 'weights', 'bodyTypes', 'skinTones', 'familyTypes', 'familyValues', 'familyStatuses', 'employmentTypes'));
    }

    public function update(Request $request, int $id)
    {
        $user = User::findOrFail($id);
        $this->authorize('update', $user);
        
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,'.$id,
            'phone' => 'nullable|string|max:20',
            'gender' => 'required|in:male,female',
            'status' => ['required', Rule::enum(UserStatus::class)],
            'password' => 'nullable|string|min:8|confirmed',
            // Profile fields validation
            'date_of_birth' => 'nullable|date',
            'religion' => 'nullable|string',
            'community_id' => ['nullable', 'exists:communities,id', new \App\Rules\CommunityBelongsToReligion($request->input('religion'))],
            'marital_status' => 'nullable|string',
            'education_level' => 'nullable|string',
            'profession' => 'nullable|string',
            'annual_income' => 'nullable|string',
            'city' => 'nullable|string',
            'state' => 'nullable|string',
            'country' => 'nullable|string',
            'diet' => 'nullable|string',
            'bio' => 'nullable|string'
        ]);

        DB::beginTransaction();
        try {
            $user->update([
                'name' => $request->name,
                'email' => $request->email,
                'phone' => $request->phone,
                'gender' => $request->gender,
                'status' => $request->status,
                'is_active' => in_array($request->status, ['active', 'pending_verification'])
            ]);
            
            if ($request->filled('password')) {
                $user->update(['password' => Hash::make($request->password)]);
            }

            $user->profile()->updateOrCreate(
                ['user_id' => $user->id],
                [
                    'date_of_birth' => $request->date_of_birth,
                    'religion' => $request->religion,
                    'community_id' => $request->community_id,
                    'marital_status' => $request->marital_status ?? 'never_married',
                    'mother_tongue' => $request->mother_tongue,
                    'height' => $request->height,
                    'weight' => $request->weight,
                    'body_type' => $request->body_type,
                    'complexion' => $request->complexion,
                    'education_level' => $request->education_level,
                    'education_field' => $request->education_field,
                    'profession' => $request->profession,
                    'annual_income' => $request->annual_income,
                    'employed_in_govt' => $request->employed_in_govt == 'yes' ? 1 : 0,
                    'city' => $request->city,
                    'state' => $request->state,
                    'country' => $request->country ?? 'India',
                    'diet' => $request->diet,
                    'bio' => $request->bio
                ]
            );

            \App\Models\FamilyDetail::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'family_type' => $request->family_type,
                    'family_values' => $request->family_values,
                    'father_name' => $request->father_name,
                    'father_occupation' => $request->father_occupation,
                    'mother_name' => $request->mother_name,
                    'mother_occupation' => $request->mother_occupation,
                    'brothers_count' => $request->brothers_count ?? 0,
                    'married_brothers' => $request->married_brothers ?? 0,
                    'sisters_count' => $request->sisters_count ?? 0,
                    'married_sisters' => $request->married_sisters ?? 0,
                    'native_place' => $request->native_place,
                    'family_about' => $request->family_about
                ]
            );
            
            $mediaService = app(\App\Services\MediaSecurityService::class);

            // Delete marked photos
            if ($request->has('delete_photos') && is_array($request->delete_photos)) {
                $photosToDelete = \App\Models\Photo::whereIn('id', $request->delete_photos)->where('user_id', $user->id)->get();
                foreach ($photosToDelete as $photo) {
                    if (Storage::disk('local')->exists($photo->path)) {
                        Storage::disk('local')->delete($photo->path);
                    }
                    if (Storage::disk('public')->exists($photo->path)) {
                        Storage::disk('public')->delete($photo->path);
                    }
                    $photo->delete();
                }
            }

            // Handle Profile Photo Replacement (sync both users.profile_photo and photos.is_primary)
            if ($request->hasFile('profile_photo')) {
                if ($user->profile_photo) {
                    if (Storage::disk('local')->exists($user->profile_photo)) {
                        Storage::disk('local')->delete($user->profile_photo);
                    }
                    if (Storage::disk('public')->exists($user->profile_photo)) {
                        Storage::disk('public')->delete($user->profile_photo);
                    }
                }
                $relativePath = $mediaService->sanitizeAndStorePhoto($request->file('profile_photo'), $user->id);
                if ($relativePath) {
                    $user->photos()->update(['is_primary' => false]);
                    \App\Models\Photo::create([
                        'user_id'       => $user->id,
                        'path'          => $relativePath,
                        'original_name' => preg_replace('/[^a-zA-Z0-9._-]/', '', $request->file('profile_photo')->getClientOriginalName() ?: 'admin_avatar.jpg'),
                        'is_primary'    => true,
                        'is_approved'   => true,
                        'sort_order'    => 0,
                    ]);
                    $user->profile_photo = $relativePath;
                    $user->save();
                }
            }

            // Handle New Gallery Images
            if ($request->hasFile('gallery_images')) {
                $count = $user->photos()->count();
                foreach ($request->file('gallery_images') as $index => $image) {
                    $relativePath = $mediaService->sanitizeAndStorePhoto($image, $user->id);
                    if ($relativePath) {
                        \App\Models\Photo::create([
                            'user_id' => $user->id,
                            'path' => $relativePath,
                            'original_name' => preg_replace('/[^a-zA-Z0-9._-]/', '', $image->getClientOriginalName()),
                            'is_primary' => false,
                            'is_approved' => true,
                            'sort_order' => $count + $index
                        ]);
                    }
                }
            }
            
            $user->profile?->updateCompletion();
            $user->touch();
            \Illuminate\Support\Facades\Cache::forget("user_profile_{$user->id}");
            \Illuminate\Support\Facades\Cache::forget("user_photos_{$user->id}");
            \Illuminate\Support\Facades\Cache::forget("user_matches_{$user->id}");

            activity()->performedOn($user)->causedBy(auth()->user())->log("Updated user profile");

            DB::commit();
            return redirect()->route('admin.users.show', $user->id)->with('success', 'User updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Error updating user: ' . $e->getMessage())->withInput();
        }
    }

    public function show(int $id)
    {
        $user = User::withTrashed()->with([
            'profile', 'photos', 'familyDetail', 'partnerPreference', 'horoscopeDetail',
            'subscriptions', 'sentInterests', 'receivedInterests',
            'adminNotes.creator', 'loginHistories', 'reportsReceived.reporter'
        ])->findOrFail($id);

        $activityLogs = Activity::causedBy($user)->orWhere(function($q) use ($user) {
            $q->where('subject_type', User::class)->where('subject_id', $user->id);
        })->latest()->limit(50)->get();

        return view('admin.users.show', compact('user', 'activityLogs'));
    }

    public function toggleActive(Request $request, int $id)
    {
        $user = User::findOrFail($id);
        $this->authorize('toggleActive', $user);

        $lifecycle = app(\App\Services\UserLifecycleService::class);
        if ($user->is_active) {
            $lifecycle->suspendUser($user, auth()->user(), 'Toggled active status by admin');
        } else {
            $lifecycle->reactivateUser($user, auth()->user());
        }

        return back()->with('success', 'User active status updated.');
    }

    public function toggleVerified(Request $request, int $id)
    {
        $user = User::findOrFail($id);
        $this->authorize('toggleVerified', $user);

        $lifecycle = app(\App\Services\UserLifecycleService::class);
        if ($user->is_verified_profile) {
            $lifecycle->rejectUser($user, auth()->user(), 'Unverified by admin');
        } else {
            $lifecycle->approveAndVerify($user, auth()->user());
        }

        return back()->with('success', 'User profile verification updated.');
    }

    public function destroy(Request $request, int $id)
    {
        $user = User::findOrFail($id);
        $this->authorize('delete', $user);

        activity()->performedOn($user)->causedBy(auth()->user())->log("Deleted user account {$user->id}");
        app(\App\Services\UserLifecycleService::class)->anonymizeAndDeleteUser($user, auth()->user());

        return redirect()->route('admin.users.index')->with('success', 'User account successfully anonymized and deleted.');
    }

    public function bulkAction(Request $request)
    {
        $request->validate([
            'action' => 'required|string',
            'ids'    => 'required|array|max:100',
            'ids.*'  => 'integer|exists:users,id',
        ]);

        $users = User::whereIn('id', $request->ids)->get();
        $lifecycle = app(\App\Services\UserLifecycleService::class);

        DB::beginTransaction();
        try {
            foreach ($users as $user) {
                switch ($request->action) {
                    case 'approve':
                        if ($this->authorize('toggleVerified', $user)) {
                            $lifecycle->approveAndVerify($user, auth()->user());
                        }
                        break;
                    case 'block':
                        if ($this->authorize('manageStatus', $user)) {
                            $lifecycle->blockAccount($user, auth()->user(), 'Bulk blocked by admin');
                        }
                        break;
                    case 'suspend':
                        if ($this->authorize('toggleActive', $user)) {
                            $lifecycle->suspendUser($user, auth()->user(), 'Bulk suspended by admin');
                        }
                        break;
                    case 'delete':
                        if ($this->authorize('delete', $user)) {
                            $lifecycle->anonymizeAndDeleteUser($user, auth()->user());
                        }
                        break;
                }
            }
            DB::commit();

            if ($request->action === 'export') {
                return response()->json(['success' => 'Export completed']);
            }

            return response()->json(['success' => 'Bulk action executed successfully.']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'An error occurred: ' . $e->getMessage()], 500);
        }
    }

    public function toggleFake(Request $request, int $id)
    {
        $user = User::findOrFail($id);
        $this->authorize('update', $user);
        $user->update([
            'is_fake' => !$user->is_fake,
            'fake_reason' => $request->reason,
            'fake_marked_by' => !$user->is_fake ? auth()->id() : null,
            'fake_marked_at' => !$user->is_fake ? now() : null,
        ]);
        
        activity()->performedOn($user)->causedBy(auth()->user())->log($user->is_fake ? 'Marked as Fake' : 'Unmarked as Fake');
        
        return back()->with('success', 'Fake status updated.');
    }
    
    public function addNote(Request $request, int $id)
    {
        $this->authorize('manageNotes', User::class);
        $request->validate(['note' => 'required|string']);
        
        AdminNote::create([
            'user_id' => $id,
            'created_by' => auth()->id(),
            'note' => $request->note,
            'visibility' => 'internal'
        ]);
        
        return back()->with('success', 'Admin note added successfully.');
    }

    public function changeStatus(Request $request, int $id)
    {
        $user = User::withTrashed()->findOrFail($id);
        $this->authorize('manageStatus', $user);

        $request->validate([
            'status' => 'required|string|in:active,suspended,blocked,deactivated,incomplete',
            'reason' => 'nullable|string|max:500',
        ]);

        $lifecycle = app(\App\Services\UserLifecycleService::class);
        $restrictionService = app(\App\Services\Account\ModerationRestrictionService::class);
        $reason = $request->input('reason');

        switch ($request->status) {
            case 'blocked':
                $lifecycle->blockAccount($user, auth()->user(), $reason ?: 'Blocked by administrator');
                break;
            case 'suspended':
                $lifecycle->suspendUser($user, auth()->user(), $reason ?: 'Suspended by administrator');
                break;
            case 'deactivated':
                app(\App\Services\Account\AccountDeactivationService::class)->deactivate($user, $reason ?: 'Deactivated by administrator');
                break;
            case 'active':
                $oldStatus = is_string($user->status) ? $user->status : ($user->status?->value ?? '');
                $user->update([
                    'status'            => 'active',
                    'is_active'         => true,
                    'suspended_at'      => null,
                    'suspension_reason' => null,
                    'banned_at'         => null,
                    'ban_reason'        => null,
                ]);
                $phone = $user->active_phone ?: User::normalizePhoneValue($user->phone);
                if (strlen($phone) === 10) {
                    $restrictionService->liftBanForPhone($phone, auth()->user(), $reason ?: 'Unbanned by administrator');
                }
                activity()->performedOn($user)->causedBy(auth()->user())->withProperties([
                    'action'     => 'admin_activate',
                    'old_status' => $oldStatus,
                    'new_status' => 'active',
                    'reason'     => $reason ?: 'Restored to active status by admin',
                ])->log("Status changed to active");
                break;
            default:
                $user->update(['status' => $request->status, 'is_active' => false]);
                break;
        }

        return back()->with('success', 'User status updated to ' . $request->status);
    }

    public function liftBanByPhone(Request $request)
    {
        $this->authorize('manageStatus', User::class);
        $request->validate([
            'phone' => 'required|string|max:20',
            'notes' => 'nullable|string|max:500',
        ]);

        $lifted = app(\App\Services\Account\ModerationRestrictionService::class)
            ->liftBanForPhone($request->input('phone'), auth()->user(), $request->input('notes'));

        activity()
            ->causedBy(auth()->user())
            ->withProperties([
                'action'       => 'lift_ban_by_phone',
                'lifted_count' => $lifted,
                'phone_last4'  => substr(User::normalizePhoneValue($request->input('phone')), -4),
                'notes'        => $request->input('notes'),
            ])
            ->log('Reviewed and lifted phone ban restriction');

        return back()->with('success', $lifted > 0 ? 'Restriction lifted for reviewed mobile number.' : 'No active restriction matched that mobile number.');
    }
}
