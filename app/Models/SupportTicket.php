<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SupportTicket extends Model
{
    protected $table = 'support_tickets';

    protected $fillable = [
        'user_id',
        'ticket_number',
        'subject',
        'category',
        'priority',
        'message',
        'status',
        'admin_reply',
        'admin_notes',
        'resolved_by',
        'resolved_at',
    ];

    protected $casts = [
        'resolved_at' => 'datetime',
    ];

    protected static function booted()
    {
        static::creating(function ($ticket) {
            if (empty($ticket->ticket_number)) {
                $datePrefix = date('Ymd');
                $lastTicket = self::where('ticket_number', 'like', "TKT-{$datePrefix}-%")
                    ->orderBy('id', 'desc')
                    ->first();

                if ($lastTicket) {
                    $parts = explode('-', $lastTicket->ticket_number);
                    $sequence = intval(end($parts)) + 1;
                } else {
                    $sequence = 1;
                }

                $ticket->ticket_number = "TKT-{$datePrefix}-" . str_pad($sequence, 4, '0', STR_PAD_LEFT);
            }
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function resolver()
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }
}
