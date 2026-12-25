<?php

namespace App\DTOs;

use App\Models\User;
use App\Services\ProfileVisibilityService;

class ProfileViewDTO
{
    public int $id;
    public string $name;
    public string $gender;
    public ?string $profile_id;
    public bool $is_verified_profile;
    public bool $is_premium;
    public bool $is_online;

    // Permissions
    public bool $can_view_contact;
    public bool $can_view_photos;
    public bool $can_view_horoscope;
    public bool $can_view_family;

    // Sensitive data guarded by permissions
    public ?string $phone = null;
    public ?string $email = null;

    // Photo details (FAIL-CLOSED: photos = [] if can_view_photos = false)
    public array $photos = [];
    public ?int $photo_count = null;
    public ?string $main_photo_url = null;

    // Sub-models or arrays
    public ?array $profile = null;
    public ?array $family = null;
    public ?array $horoscope = null;
    public ?array $preferences = null;

    public function __construct(User $targetUser, ?User $viewer, ProfileVisibilityService $visibilityService)
    {
        $this->id = $targetUser->id;
        $this->name = $targetUser->name;
        $this->gender = $targetUser->gender ?? '';
        $this->profile_id = $targetUser->profile_id;
        $this->is_verified_profile = (bool) $targetUser->is_verified_profile;
        $this->is_premium = (bool) $targetUser->isPremium();
        $this->is_online = (bool) $targetUser->isOnline();

        // Check Permissions
        $this->can_view_contact   = $visibilityService->canViewContactDetails($viewer, $targetUser);
        $this->can_view_photos    = $visibilityService->canViewPhotos($viewer, $targetUser);
        $this->can_view_horoscope = $visibilityService->canViewHoroscope($viewer, $targetUser);
        $this->can_view_family    = $visibilityService->canViewFamilyDetails($viewer, $targetUser);

        // Contact details
        if ($this->can_view_contact) {
            $this->phone = $targetUser->phone;
            $this->email = $targetUser->email;
        }

        // FAIL-CLOSED Photo Protection: Never expose file paths, thumbnails, or signed URLs if unauthorized
        if ($this->can_view_photos) {
            $this->photo_count = $targetUser->photos()->where('is_approved', true)->count();
            $this->main_photo_url = $targetUser->photo_url;
            $this->photos = $targetUser->photos()
                ->where('is_approved', true)
                ->get()
                ->map(fn($p) => [
                    'id' => $p->id,
                    'url' => route('photos.stream', $p->id),
                    'is_primary' => (bool) $p->is_primary,
                ])
                ->toArray();
        } else {
            $this->photos = [];
            $this->main_photo_url = null;
            // Privacy protection: If strictly private, do not disclose count metadata
            $this->photo_count = ($targetUser->photo_visibility === 'private')
                ? null
                : $targetUser->photos()->where('is_approved', true)->count();
        }

        // Safe Whitelisted Profile data (Prevents leaking internal tokens, user_ids, admin notes, etc.)
        if ($targetUser->profile) {
            $p = $targetUser->profile;
            $this->profile = [
                'profile_for'     => $p->profile_for,
                'date_of_birth'   => $p->date_of_birth,
                'religion'        => $p->religion,
                'mother_tongue'   => $p->mother_tongue,
                'marital_status'  => $p->marital_status,
                'have_children'   => $p->have_children !== null ? (bool) $p->have_children : null,
                'height'          => $p->height,
                'weight'          => $p->weight,
                'body_type'       => $p->body_type,
                'complexion'      => $p->complexion,
                'diet'            => $p->diet,
                'smoking'         => $p->smoking,
                'drinking'        => $p->drinking,
                'education_level' => $p->education_level,
                'education_field' => $p->education_field,
                'college'         => $p->college,
                'profession'      => $p->profession,
                'job_title'       => $p->job_title,
                'company'         => $p->company,
                'annual_income'   => $p->annual_income,
                'city'            => $p->city,
                'state'           => $p->state,
                'country'         => $p->country,
                'bio'             => $p->bio,
                'hobbies'         => $p->hobbies,
                'profile_completion' => $p->profile_completion,
            ];
        }

        // Safe Whitelisted Family details
        if ($this->can_view_family && $targetUser->familyDetail) {
            $f = $targetUser->familyDetail;
            $this->family = [
                'father_name'       => $f->father_name,
                'mother_name'       => $f->mother_name,
                'family_type'       => $f->family_type,
                'family_values'     => $f->family_values,
                'family_status'     => $f->family_status,
                'father_occupation' => $f->father_occupation,
                'mother_occupation' => $f->mother_occupation,
                'brothers_count'    => $f->brothers_count,
                'married_brothers'   => $f->married_brothers,
                'sisters_count'     => $f->sisters_count,
                'married_sisters'    => $f->married_sisters,
                'native_place'      => $f->native_place,
                'family_location'   => $f->family_location,
                'family_about'      => $f->family_about,
            ];
        }

        // Safe Whitelisted Horoscope details
        if ($this->can_view_horoscope && $targetUser->horoscopeDetail) {
            $h = $targetUser->horoscopeDetail;
            $this->horoscope = [
                'rashi'       => $h->rashi,
                'nakshatra'   => $h->nakshatra,
                'manglik'     => $h->manglik,
                'gotra'       => $h->gotra,
                'birth_time'  => $h->birth_time,
                'birth_place' => $h->birth_place,
            ];
        }

        // Safe Whitelisted Partner Preferences
        if ($targetUser->partnerPreference) {
            $pref = $targetUser->partnerPreference;
            $this->preferences = [
                'age_from'            => $pref->age_from,
                'age_to'              => $pref->age_to,
                'height_from'         => $pref->height_from,
                'height_to'           => $pref->height_to,
                'marital_status'      => $pref->marital_status,
                'religion'            => $pref->religion,
                'mother_tongue'       => $pref->mother_tongue,
                'education'           => $pref->education,
                'profession'          => $pref->profession,
                'industry'            => $pref->industry,
                'preferred_countries' => $pref->preferred_countries,
                'preferred_states'    => $pref->preferred_states,
                'preferred_cities'    => $pref->preferred_cities,
                'diet'                => $pref->diet,
                'smoking'             => $pref->smoking,
                'drinking'            => $pref->drinking,
                'family_type'         => $pref->family_type,
                'family_values'       => $pref->family_values,
                'about_match'         => $pref->about_match,
            ];
        }
    }

    public static function fromUser(User $targetUser, ?User $viewer = null): self
    {
        $service = app(ProfileVisibilityService::class);
        return new self($targetUser, $viewer, $service);
    }

    public function toArray(): array
    {
        return [
            'id'                  => $this->id,
            'name'                => $this->name,
            'gender'              => $this->gender,
            'profile_id'          => $this->profile_id,
            'is_verified_profile' => $this->is_verified_profile,
            'is_premium'          => $this->is_premium,
            'is_online'           => $this->is_online,
            'can_view_contact'    => $this->can_view_contact,
            'can_view_photos'     => $this->can_view_photos,
            'can_view_horoscope'  => $this->can_view_horoscope,
            'can_view_family'     => $this->can_view_family,
            'phone'               => $this->phone,
            'email'               => $this->email,
            'photos'              => $this->photos,
            'photo_count'         => $this->photo_count,
            'main_photo_url'      => $this->main_photo_url,
            'profile'             => $this->profile,
            'family'              => $this->family,
            'horoscope'           => $this->horoscope,
            'preferences'         => $this->preferences,
        ];
    }
}
