<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;
use App\Services\ProfileCompletionService;

class Profile extends Model
{
    protected $fillable = [
        'user_id', 'profile_for', 'date_of_birth', 'religion', 'community_id', 'mother_tongue',
        'marital_status', 'have_children', 'children_count', 'height', 'weight',
        'body_type', 'complexion', 'diet', 'smoking', 'drinking', 'exercise',
        'education_level', 'education_field', 'college', 'profession', 'work_status', 'work_experience', 'company',
        'job_title', 'annual_income', 'employed_in_govt', 'city', 'state', 'country',
        'pincode', 'willing_to_relocate', 'bio', 'hobbies', 'languages_known',
        'profile_completion', 'is_premium', 'membership_type',
    ];

    protected $casts = [
        'date_of_birth'       => 'date',
        'have_children'       => 'boolean',
        'employed_in_govt'    => 'boolean',
        'willing_to_relocate' => 'boolean',
        'is_premium'          => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function community()
    {
        return $this->belongsTo(Community::class);
    }

    // ─── Computed Attributes ────────────────────────────────────────────
    protected function age(): Attribute
    {
        return Attribute::make(
            get: function () {
                if (!$this->date_of_birth) return null;
                return $this->date_of_birth instanceof \Carbon\CarbonInterface
                    ? $this->date_of_birth->age
                    : \Carbon\Carbon::parse($this->date_of_birth)->age;
            }
        );
    }

    public function calculateCompletion(): int
    {
        if (!$this->user) {
            return 0;
        }
        return app(ProfileCompletionService::class)->calculate($this->user)['percentage'];
    }

    public function updateCompletion(): void
    {
        $this->update(['profile_completion' => $this->calculateCompletion()]);

        if ($this->user) {
            app(\App\Services\ReferralService::class)->evaluateTriggersForUser($this->user, 'profile_updated');
        }
    }
}
