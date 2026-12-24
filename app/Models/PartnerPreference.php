<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PartnerPreference extends Model
{
    protected $fillable = [
        'user_id',
        'age_from', 'age_to',
        'age_min', 'age_max',
        'height_from', 'height_to',
        'height_min', 'height_max',
        'height_from_cm', 'height_to_cm',
        'marital_status', 'religion', 'education', 'profession', 'industry',
        'mother_tongue', 'annual_income',
        'country', 'state', 'city',
        'preferred_countries', 'preferred_states', 'preferred_cities',
        'diet', 'smoking', 'drinking',
        'family_type', 'family_values',
        'priorities',
        'with_photo_only', 'verified_only', 'about_match',
    ];

    protected $casts = [
        'with_photo_only'     => 'boolean',
        'verified_only'       => 'boolean',
        'priorities'          => 'array',
        'marital_status'      => 'array',
        'religion'            => 'array',
        'education'           => 'array',
        'profession'          => 'array',
        'industry'            => 'array',
        'mother_tongue'       => 'array',
        'preferred_countries' => 'array',
        'preferred_states'    => 'array',
        'preferred_cities'    => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function preferredCommunities()
    {
        return $this->belongsToMany(Community::class, 'partner_preference_communities');
    }

    // ─── Age & Height Range Aliases (Without Injecting Nonexistent DB Columns) ─────
    public function getAgeMinAttribute() { return $this->attributes['age_from'] ?? null; }
    public function setAgeMinAttribute($value) { $this->attributes['age_from'] = $value; }

    public function getAgeMaxAttribute() { return $this->attributes['age_to'] ?? null; }
    public function setAgeMaxAttribute($value) { $this->attributes['age_to'] = $value; }

    public function getHeightMinAttribute() { return $this->attributes['height_from'] ?? null; }
    public function setHeightMinAttribute($value) { $this->attributes['height_from'] = $value; }

    public function getHeightMaxAttribute() { return $this->attributes['height_to'] ?? null; }
    public function setHeightMaxAttribute($value) { $this->attributes['height_to'] = $value; }

    /**
     * Convert an array or string preference value into a safe human-readable string.
     */
    public static function formatDisplayValue(mixed $value, string $default = 'Open to All'): string
    {
        if (empty($value)) {
            return $default;
        }
        if (is_array($value)) {
            $cleaned = array_filter($value, fn($v) => !empty($v) && !in_array(strtolower(trim($v)), ['any', 'all', 'open to all', "doesn't matter"]));
            return !empty($cleaned) ? implode(', ', $cleaned) : $default;
        }
        return (string) $value;
    }

    public function getMaritalStatusTextAttribute(): string
    {
        return self::formatDisplayValue($this->marital_status, 'Open to All');
    }

    public function getReligionTextAttribute(): string
    {
        return self::formatDisplayValue($this->religion, 'Open to All');
    }

    public function getEducationTextAttribute(): string
    {
        return self::formatDisplayValue($this->education, 'Open to All');
    }

    public function getProfessionTextAttribute(): string
    {
        return self::formatDisplayValue($this->profession, 'Open to All');
    }

    public function getMotherTongueTextAttribute(): string
    {
        return self::formatDisplayValue($this->mother_tongue, 'Open to All');
    }
}
