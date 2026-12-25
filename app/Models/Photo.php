<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Photo extends Model
{
    protected $fillable = ['user_id', 'path', 'original_name', 'is_primary', 'is_approved', 'sort_order'];

    protected $casts = ['is_primary' => 'boolean', 'is_approved' => 'boolean'];

    protected $appends = ['url'];

    public function user() { return $this->belongsTo(User::class); }

    public function getUrlAttribute(): string
    {
        if (str_starts_with($this->path, 'http://') || str_starts_with($this->path, 'https://')) {
            return $this->path;
        }
        if (str_starts_with($this->path, 'assets/')) {
            return asset($this->path);
        }
        $pv = substr(md5((string) ($this->path . '|' . ($this->updated_at?->timestamp ?? '0'))), 0, 10);
        return route('photos.stream', $this->id) . '?pv=' . $pv;
    }
}
