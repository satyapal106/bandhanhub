<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserReport extends Model
{
    protected $table = 'user_reports';

    protected $fillable = [
        'reporter_id',
        'reported_id',
        'reason',
        'details',
        'status',
        'admin_reply',
        'admin_notes',
        'action_taken',
        'resolved_by',
        'resolved_at',
    ];

    protected $casts = [
        'resolved_at' => 'datetime',
    ];

    public function reporter()
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    public function reported()
    {
        return $this->belongsTo(User::class, 'reported_id');
    }

    public function resolver()
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public static function previousReportsCount(int $reportedUserId): array
    {
        return [
            'total' => self::where('reported_id', $reportedUserId)->count(),
            'resolved' => self::where('reported_id', $reportedUserId)->where('status', 'resolved')->count(),
            'pending' => self::where('reported_id', $reportedUserId)->where('status', 'pending')->count(),
        ];
    }
}
