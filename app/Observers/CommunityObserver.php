<?php

namespace App\Observers;

use App\Models\Community;
use Illuminate\Support\Str;

class CommunityObserver
{
    public function creating(Community $community): void
    {
        if (empty($community->slug) && !empty($community->name)) {
            $community->slug = Str::slug($community->name);
        }
    }

    public function updating(Community $community): void
    {
        if ($community->isDirty('name') && empty($community->slug)) {
            $community->slug = Str::slug($community->name);
        }
    }
}
