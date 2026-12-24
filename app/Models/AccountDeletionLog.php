<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccountDeletionLog extends Model
{
    protected $fillable = [
        'user_id',
        'reason_code',
        'reason_text',
        'status',
        'had_active_subscription',
        'requested_at',
        'completed_at',
    ];

    protected $casts = [
        'had_active_subscription' => 'boolean',
        'requested_at'            => 'datetime',
        'completed_at'            => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public const REASON_OPTIONS = [
        'found_partner'      => 'Found my life partner',
        'marriage_fixed'     => 'Marriage fixed',
        'not_looking'        => 'Not looking for a partner anymore',
        'privacy_concerns'   => 'Privacy concerns',
        'too_many_requests'  => 'Too many unwanted requests',
        'not_satisfied'      => 'Not satisfied with the service',
        'technical_issues'   => 'Technical issues',
        'created_by_mistake' => 'Created account by mistake',
        'other'              => 'Other',
    ];
}
