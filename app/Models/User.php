<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;
use Illuminate\Database\Eloquent\SoftDeletes;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable, HasRoles, SoftDeletes;

    protected $fillable = [
        'public_id', 'referral_code', 'referred_by_user_id', 'referred_by_code',
        'name', 'email', 'password', 'phone', 'active_phone', 'role', 'gender',
        'is_active', 'status', 'registration_step', 'registration_completed_at',
        'deactivated_at', 'deactivation_reason', 'deletion_requested_at',
        'deletion_reason', 'deleted_phone_hash', 'suspended_at',
        'suspension_reason', 'banned_at', 'ban_reason',
        'warning_count', 'is_verified_profile',
        'verification_status', 'profile_verified_at', 'identity_verified_at',
        'contact_visibility', 'photo_visibility', 'horoscope_visibility', 'family_visibility',
        'dob_visibility', 'income_visibility', 'contact_details_visibility',
        'notification_preference', 'message_privacy', 'is_profile_paused',
        'admin_verified', 'is_fake', 'fake_reason',
        'fake_marked_by', 'fake_marked_at', 'otp', 'otp_expires_at',
        'phone_verified', 'profile_photo', 'last_seen_at',
        'featured_until', 'featured_by', 'trusted_until', 'trusted_by',
        'fcm_token'
    ];

    protected static function booted(): void
    {
        static::creating(function ($user) {
            if (empty($user->public_id)) {
                $user->public_id = \Illuminate\Support\Str::random(12);
            }
            if (empty($user->referral_code)) {
                $user->referral_code = static::generateUniqueReferralCode();
            }
        });

        static::saving(function ($user) {
            $statusStr = strtolower(is_string($user->status) ? $user->status : ($user->status?->value ?? 'active'));
            if ($statusStr === 'deleted' || $user->deleted_at !== null) {
                $user->active_phone = null;
                return;
            }
            if (!empty($user->phone) && !str_starts_with((string) $user->phone, 'deleted_')) {
                $user->active_phone = static::normalizePhoneValue((string) $user->phone);
            } else {
                $user->active_phone = null;
            }
        });
    }

    public static function normalizePhoneValue(?string $raw): string
    {
        $clean = preg_replace('/[^0-9]/', '', (string) $raw);
        if (strlen($clean) === 12 && str_starts_with($clean, '91')) {
            $clean = substr($clean, 2);
        } elseif (strlen($clean) === 11 && str_starts_with($clean, '0')) {
            $clean = substr($clean, 1);
        }
        return $clean;
    }

    protected $hidden = ['password', 'remember_token', 'otp', 'fcm_token', 'deleted_phone_hash'];
    protected $appends = ['photo_url'];
    protected $attributes = [
        'contact_visibility' => 'private',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at'         => 'datetime',
            'profile_verified_at'       => 'datetime',
            'identity_verified_at'      => 'datetime',
            'otp_expires_at'            => 'datetime',
            'last_seen_at'              => 'datetime',
            'fake_marked_at'            => 'datetime',
            'registration_completed_at' => 'datetime',
            'deactivated_at'            => 'datetime',
            'deletion_requested_at'     => 'datetime',
            'suspended_at'              => 'datetime',
            'banned_at'                 => 'datetime',
            'password'                  => 'hashed',
            'registration_step'         => 'integer',
            'is_active'                 => 'boolean',
            'is_profile_paused'         => 'boolean',
            'is_verified_profile'       => 'boolean',
            'verification_status'       => \App\Enums\VerificationStatus::class,
            'phone_verified'            => 'boolean',
            'admin_verified'            => 'boolean',
            'is_fake'                   => 'boolean',
            'featured_until'            => 'datetime',
            'trusted_until'             => 'datetime',
            'created_at'                => 'datetime',
            'updated_at'                => 'datetime',
        ];
    }

    public function setVerificationStatusAttribute($value): void
    {
        $status = $value instanceof \App\Enums\VerificationStatus 
            ? $value 
            : \App\Enums\VerificationStatus::tryFrom((string) $value);

        $statusValue = $status?->value ?? (string) $value;
        $this->attributes['verification_status'] = $statusValue;

        if ($status === \App\Enums\VerificationStatus::VERIFIED) {
            $this->attributes['is_verified_profile'] = true;
            if (empty($this->attributes['profile_verified_at'])) {
                $this->attributes['profile_verified_at'] = now();
            }
        } else {
            $this->attributes['is_verified_profile'] = false;
            if ($status === \App\Enums\VerificationStatus::REJECTED || $status === \App\Enums\VerificationStatus::PENDING) {
                $this->attributes['profile_verified_at'] = null;
            }
        }
    }

    // ─── Relationships ──────────────────────────────────────────────────
    public function profile()
    {
        return $this->hasOne(Profile::class);
    }

    public function verifications()
    {
        return $this->hasMany(ProfileVerification::class);
    }

    public function photos()
    {
        return $this->hasMany(Photo::class)->orderBy('sort_order');
    }

    public function primaryPhoto()
    {
        return $this->hasOne(Photo::class)->where('is_primary', true);
    }

    public function familyDetail()
    {
        return $this->hasOne(FamilyDetail::class);
    }

    public function partnerPreference()
    {
        return $this->hasOne(PartnerPreference::class);
    }

    public function horoscopeDetail()
    {
        return $this->hasOne(HoroscopeDetail::class);
    }

    public function sentInterests()
    {
        return $this->hasMany(Interest::class, 'sender_id');
    }

    public function receivedInterests()
    {
        return $this->hasMany(Interest::class, 'receiver_id');
    }

    public function adminNotes()
    {
        return $this->hasMany(AdminNote::class);
    }

    public function loginHistories()
    {
        return $this->hasMany(LoginHistory::class);
    }

    public function reportsFiled()
    {
        return $this->hasMany(Report::class, 'reporter_id');
    }

    public function reportsReceived()
    {
        return $this->hasMany(Report::class, 'reported_id');
    }

    public function favorites()
    {
        return $this->hasMany(Favorite::class);
    }

    public function favoritedUsers()
    {
        return $this->belongsToMany(User::class, 'favorites', 'user_id', 'favorite_user_id')
                    ->withTimestamps();
    }

    public function profileVisits()
    {
        return $this->hasMany(ProfileVisitor::class, 'profile_owner_id');
    }

    public function myVisits()
    {
        return $this->hasMany(ProfileVisitor::class, 'visitor_id');
    }

    public function blockedUsers()
    {
        return $this->hasMany(BlockedUser::class, 'user_id');
    }

    public function blockedByUsers()
    {
        return $this->hasMany(BlockedUser::class, 'blocked_id');
    }

    public function subscription()
    {
        return $this->hasOne(Subscription::class)->where('status', 'active')->latest();
    }

    public function subscriptions()
    {
        return $this->hasMany(Subscription::class);
    }


    public function notifications()
    {
        return $this->hasMany(UserNotification::class)->latest();
    }

    public function conversations()
    {
        return $this->hasMany(Conversation::class, 'user_one_id')
                    ->orWhere('user_two_id', $this->id);
    }

    // ─── Helpers ────────────────────────────────────────────────────────
    public function isAdmin(): bool
    {
        return $this->hasRole('Admin')
            || $this->hasRole('Super Admin')
            || strtolower(trim((string) $this->role)) === 'admin';
    }

    public function isModerator(): bool
    {
        return $this->hasRole('Admin') || $this->hasRole('Super Admin') || $this->hasRole('Moderator') || in_array($this->role, ['admin', 'moderator']);
    }

    public function hasActiveSubscription(): bool
    {
        $hasActivePaid = $this->subscriptions()
            ->where('status', 'active')
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->where(function ($q) {
                $q->where('amount', '>', 0)
                  ->orWhereNotIn(\Illuminate\Support\Facades\DB::raw("LOWER(COALESCE(NULLIF(plan, ''), plan_name, ''))"), ['', 'free', 'basic', 'free plan', 'free member']);
            })
            ->exists();

        if ($hasActivePaid) {
            return true;
        }

        $hasPaidHistory = $this->subscriptions()
            ->where(function ($q) {
                $q->where('amount', '>', 0)
                  ->orWhereNotIn(\Illuminate\Support\Facades\DB::raw("LOWER(COALESCE(NULLIF(plan, ''), plan_name, ''))"), ['', 'free', 'basic', 'free plan', 'free member']);
            })
            ->exists();

        if ($hasPaidHistory) {
            return false;
        }

        return (bool) ($this->profile && $this->profile->is_premium);
    }

    public function isPremium(): bool
    {
        return $this->hasActiveSubscription();
    }

    public static function generateUniqueReferralCode(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        do {
            $suffix = '';
            for ($i = 0; $i < 6; $i++) {
                $suffix .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
            $code = 'BH' . $suffix;
        } while (static::withTrashed()->where('referral_code', $code)->exists());

        return $code;
    }

    public function referredBy()
    {
        return $this->belongsTo(User::class, 'referred_by_user_id')->withTrashed();
    }

    public function referralsMade()
    {
        return $this->hasMany(Referral::class, 'referrer_id');
    }

    public function referralReceived()
    {
        return $this->hasOne(Referral::class, 'referred_user_id');
    }

    public function scopeByActivePhone($query, string $rawPhone)
    {
        $clean = static::normalizePhoneValue($rawPhone);

        return $query->whereNull('deleted_at')
            ->where('status', '!=', 'deleted')
            ->where(function ($q) use ($rawPhone, $clean) {
                $q->where('active_phone', $clean)
                  ->orWhere('phone', $clean)
                  ->orWhere('phone', '+91' . $clean)
                  ->orWhere('phone', '91' . $clean)
                  ->orWhere('phone', '0' . $clean)
                  ->orWhere('phone', $rawPhone);
            });
    }

    public function isModerationRestricted(): bool
    {
        $statusStr = strtolower(is_string($this->status) ? $this->status : ($this->status?->value ?? 'active'));
        return in_array($statusStr, ['suspended', 'blocked'], true);
    }

    public function isOperable(): bool
    {
        $statusStr = is_string($this->status) ? $this->status : ($this->status?->value ?? 'active');

        return $this->is_active === true
            && $this->deleted_at === null
            && strtolower($statusStr) === 'active';
    }

    public function isOnline(): bool
    {
        return $this->last_seen_at && $this->last_seen_at->diffInSeconds(now()) <= 60;
    }

    public function getShortNameAttribute(): string
    {
        $parts = array_values(array_filter(explode(' ', trim($this->name ?? ''))));
        if (count($parts) > 1) {
            $lastName = end($parts);
            return $parts[0] . ' ' . mb_substr($lastName, 0, 1) . '.';
        }
        return $this->name ?? '';
    }

    private static function resolveDirectPhotoUrl(?string $path): ?string
    {
        if (!$path) {
            return null;
        }
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }
        if (str_starts_with($path, 'assets/')) {
            return asset($path);
        }
        return null;
    }

    public function photoVersionToken(): string
    {
        $primaryPhoto = $this->relationLoaded('primaryPhoto') ? $this->primaryPhoto : $this->primaryPhoto()->first();
        $seed = (string) ($this->profile_photo ?: ($primaryPhoto?->path ?: '') . '|' . ($primaryPhoto?->id ?? '') . '|' . ($this->updated_at?->timestamp ?? '0'));
        return substr(md5($seed), 0, 10);
    }

    public function getPhotoUrlAttribute(): string
    {
        $pv = $this->photoVersionToken();
        if ($this->profile_photo) {
            return static::resolveDirectPhotoUrl($this->profile_photo)
                ?? (route('photos.profile', $this->id) . '?pv=' . $pv);
        }
        $primaryPhoto = $this->relationLoaded('primaryPhoto') ? $this->primaryPhoto : $this->primaryPhoto()->first();
        if ($primaryPhoto && $primaryPhoto->path) {
            return static::resolveDirectPhotoUrl($primaryPhoto->path)
                ?? (route('photos.stream', $primaryPhoto->id) . '?pv=' . $pv);
        }
        return static::defaultPhotoUrl($this->gender);
    }

    /**
     * Resolve profile card photo URL, issuing a short-lived relative signed stream URL
     * for unauthenticated visitors when the user's photo visibility is public.
     */
    public function cardPhotoUrl(?User $viewer = null): string
    {
        $viewer ??= \Illuminate\Support\Facades\Auth::user();

        if (!$this->isOperable() && (!$viewer || ($viewer->id !== $this->id && !$viewer->isAdmin()))) {
            return static::defaultPhotoUrl($this->gender);
        }

        $visibilityService = app(\App\Services\ProfileVisibilityService::class);
        if (!$visibilityService->canViewPhotos($viewer, $this)) {
            return static::defaultPhotoUrl($this->gender);
        }

        $expiresAt = \Illuminate\Support\Carbon::createFromTimestamp(((int) floor(time() / 43200) + 2) * 43200);
        $pv = $this->photoVersionToken();

        if ($this->profile_photo) {
            if ($direct = static::resolveDirectPhotoUrl($this->profile_photo)) {
                return $direct;
            }
            return $viewer
                ? (route('photos.profile', $this->id) . '?pv=' . $pv)
                : \Illuminate\Support\Facades\URL::temporarySignedRoute('photos.profile', $expiresAt, ['id' => $this->id, 'pv' => $pv], false);
        }

        $primaryPhoto = $this->relationLoaded('primaryPhoto') ? $this->primaryPhoto : $this->primaryPhoto()->first();
        if ($primaryPhoto && $primaryPhoto->path) {
            $canSeeUnapproved = $viewer && ($viewer->id === $this->id || $viewer->isAdmin());
            if (!$primaryPhoto->is_approved && !$canSeeUnapproved) {
                return static::defaultPhotoUrl($this->gender);
            }
            if ($direct = static::resolveDirectPhotoUrl($primaryPhoto->path)) {
                return $direct;
            }
            return $viewer
                ? (route('photos.stream', $primaryPhoto->id) . '?pv=' . $pv)
                : \Illuminate\Support\Facades\URL::temporarySignedRoute('photos.stream', $expiresAt, ['id' => $primaryPhoto->id, 'pv' => $pv], false);
        }

        return static::defaultPhotoUrl($this->gender);
    }

    /**
     * Resolve the default gender-appropriate avatar URL.
     */
    public static function defaultPhotoUrl(?string $gender = null): string
    {
        $isMale = in_array(strtolower(trim((string) $gender)), ['male', 'man'], true);
        return asset('assets/images/' . ($isMale ? 'male.webp' : 'female.webp'));
    }

    public function getProfileIdAttribute(): string
    {
        $prefix = match (strtolower($this->gender ?? '')) {
            'male', 'man' => 'BHM',
            'female', 'woman' => 'BHF',
            default => 'BH',
        };
        return $prefix . str_pad($this->id, 5, '0', STR_PAD_LEFT);
    }

    public function unreadNotificationsCount(): int
    {
        return $this->notifications()
            ->whereNull('read_at')
            ->where('type', '!=', 'new_message')
            ->count();
    }

    public function unreadMessagesCount(): int
    {
        $conversations = Conversation::where('user_one_id', $this->id)
            ->orWhere('user_two_id', $this->id)
            ->get();

        if ($conversations->isEmpty()) {
            return 0;
        }

        $total = 0;
        foreach ($conversations as $conv) {
            $total += $conv->unreadCountFor($this->id);
        }

        return $total;
    }

    public function hasBlockedUser(int $userId): bool
    {
        return $this->blockedUsers()->where('blocked_id', $userId)->exists();
    }

    public function hasFavorited(int $userId): bool
    {
        return $this->favorites()->where('favorite_user_id', $userId)->exists();
    }

    public function interestWith(int $userId): ?Interest
    {
        return Interest::where(function ($q) use ($userId) {
            $q->where('sender_id', $this->id)->where('receiver_id', $userId);
        })->orWhere(function ($q) use ($userId) {
            $q->where('sender_id', $userId)->where('receiver_id', $this->id);
        })->first();
    }

    /**
     * Users are connected once an interest request between them has been accepted.
     */
    public function hasMutualAcceptanceWith(int $userId): bool
    {
        return Interest::where('status', 'accepted')
            ->where(function ($q) use ($userId) {
                $q->where(function ($pair) use ($userId) {
                    $pair->where('sender_id', $this->id)->where('receiver_id', $userId);
                })->orWhere(function ($pair) use ($userId) {
                    $pair->where('sender_id', $userId)->where('receiver_id', $this->id);
                });
            })
            ->exists();
    }

    public function hasAcceptedInterestWith(int $userId): bool
    {
        return $this->hasMutualAcceptanceWith($userId);
    }

    public function anonymizeAndSoftDelete(): void
    {
        app(\App\Services\UserLifecycleService::class)->anonymizeAndDeleteUser($this, auth()->user());
    }

    // ─── Matrimonial Visibility Scopes ─────────────────────────────────
    public function scopeExcludeAdmins($query)
    {
        return $query
            ->where(function ($q) {
                $q->whereNull('role')
                  ->orWhereRaw("LOWER(TRIM(role)) != 'admin'");
            })
            ->whereDoesntHave('roles', function ($rq) {
                $rq->whereIn(\Illuminate\Support\Facades\DB::raw('LOWER(name)'), ['admin', 'super admin']);
            });
    }

    public function scopeOperableMembers($query)
    {
        return $query->where('status', 'active')
                     ->where('is_active', true)
                     ->whereNull('deleted_at')
                     ->whereRaw("LOWER(TRIM(COALESCE(name, ''))) != 'deleted user'")
                     ->excludeAdmins();
    }

    public function scopeActiveAndApproved($query)
    {
        return $query->where('status', 'active')
                     ->where('is_active', true)
                     ->where('is_profile_paused', false)
                     ->where('is_fake', false)
                     ->whereNull('deleted_at')
                     ->excludeAdmins();
    }

    public function scopeOppositeGenderOf($query, ?User $user)
    {
        if (!$user) {
            return $query;
        }

        $userGender = strtolower(trim((string) ($user->gender ?? $user->profile?->gender ?? '')));
        if (empty($userGender)) {
            return $query;
        }

        $userIsMale = in_array($userGender, ['male', 'man', 'm']);
        $targetGenders = $userIsMale ? ['female', 'woman', 'f'] : ['male', 'man', 'm'];

        return $query->where(function ($q) use ($targetGenders) {
            $q->whereIn(\Illuminate\Support\Facades\DB::raw('LOWER(TRIM(gender))'), $targetGenders)
              ->orWhereHas('profile', function ($pq) use ($targetGenders) {
                  $pq->whereIn(\Illuminate\Support\Facades\DB::raw('LOWER(TRIM(gender))'), $targetGenders);
              });
        });
    }

    public function scopeExcludeUserAndBlocked($query, ?User $user)
    {
        if (!$user) {
            return $query;
        }

        $blockedIds = $user->blockedUsers()->pluck('blocked_id')->toArray();
        $blockedByIds = $user->blockedByUsers()->pluck('user_id')->toArray();
        $allExcludedIds = array_unique(array_merge([$user->id], $blockedIds, $blockedByIds));

        return $query->whereNotIn('id', $allExcludedIds);
    }

    // ─── Bidirectional Match Percentage & Explainable Score ────────────────
    public function calculateMatchDetails(User $target): array
    {
        return app(\App\Services\MatchingService::class)->evaluateMatch($this, $target);
    }

    public function calculateMatchScore(User $target): int
    {
        return $this->calculateMatchDetails($target)['score'];
    }

    public function sendPasswordResetNotification($token): void
    {
        app(\App\Services\EmailNotificationService::class)->sendResetPassword($this, $token);
    }
}
