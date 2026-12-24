<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SuccessStory extends Model
{
    protected $fillable = [
        'user_one_id', 'user_two_id', 'title', 'story', 'couple_photo',
        'city', 'marriage_date', 'is_published', 'is_featured', 'views_count',
    ];
    protected $casts = [
        'marriage_date' => 'date',
        'is_published'  => 'boolean',
        'is_featured'   => 'boolean',
    ];

    public function userOne() { return $this->belongsTo(User::class, 'user_one_id'); }
    public function userTwo() { return $this->belongsTo(User::class, 'user_two_id'); }

    public function getCouplePhotoUrlAttribute(): string
    {
        return $this->couple_photo ? asset('storage/'.$this->couple_photo) : asset('assets/images/couple-default.jpg');
    }

    public function scopePublished($query)  { return $query->where('is_published', true); }
    public function scopeFeatured($query)   { return $query->where('is_featured', true); }
}
