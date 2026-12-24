<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FamilyDetail extends Model
{
    protected $fillable = [
        'user_id', 'family_type', 'family_values', 'family_status',
        'father_name', 'father_occupation', 'mother_name', 'mother_occupation',
        'brothers_count', 'married_brothers', 'sisters_count', 'married_sisters',
        'native_place', 'family_location', 'family_about',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
