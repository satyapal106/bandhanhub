<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RestrictedIdentifier extends Model
{
    protected $fillable = [
        'identifier_hash',
        'identifier_type',
        'restriction_type',
        'reason',
        'source_user_id',
        'restricted_by',
        'restricted_at',
        'lifted_at',
        'lifted_by',
        'review_notes',
    ];

    protected $casts = [
        'restricted_at' => 'datetime',
        'lifted_at'     => 'datetime',
    ];

    public function sourceUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'source_user_id')->withTrashed();
    }

    public function scopeActive($query)
    {
        return $query->whereNull('lifted_at');
    }
}
