<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HoroscopeDetail extends Model
{
    protected $fillable = [
        'user_id',
        'birth_time',
        'birth_place',
        'rashi',
        'nakshatra',
        'manglik',
        'gotra',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
