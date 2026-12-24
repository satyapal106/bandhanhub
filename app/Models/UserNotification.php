<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserNotification extends Model
{
    protected $table    = 'user_notifications';
    protected $fillable = [
        'user_id', 'from_user_id', 'type', 'title', 'message', 'link', 'read_at',
    ];
    protected $casts = ['read_at' => 'datetime'];

    public function user()     { return $this->belongsTo(User::class); }
    public function fromUser() { return $this->belongsTo(User::class, 'from_user_id'); }

    public function isRead(): bool { return $this->read_at !== null; }

    public function markAsRead(): void
    {
        if (!$this->isRead()) {
            $this->update(['read_at' => now()]);
        }
    }

    // ─── Factory method ─────────────────────────────────────────────────
    public static function send(int $userId, string $type, string $title, string $message, int $fromUserId = null, string $link = null): static
    {
        return static::create([
            'user_id'      => $userId,
            'from_user_id' => $fromUserId,
            'type'         => $type,
            'title'        => $title,
            'message'      => $message,
            'link'         => $link,
        ]);
    }
}
