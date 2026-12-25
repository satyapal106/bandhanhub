<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Conversation extends Model
{
    protected $fillable = ['user_one_id', 'user_two_id', 'interest_id', 'last_message_at'];
    protected $casts    = ['last_message_at' => 'datetime'];

    public function userOne() { return $this->belongsTo(User::class, 'user_one_id'); }
    public function userTwo() { return $this->belongsTo(User::class, 'user_two_id'); }
    public function interest(){ return $this->belongsTo(Interest::class); }
    public function messages() { return $this->hasMany(Message::class); }
    public function latestMessage() { return $this->hasOne(Message::class)->latestOfMany(); }

    public function otherUser(int $authUserId): ?User
    {
        return $this->user_one_id === $authUserId ? $this->userTwo : $this->userOne;
    }

    public function unreadCountFor(int $userId): int
    {
        $otherUserId = $this->user_one_id === $userId ? $this->user_two_id : $this->user_one_id;

        $directUnread = $this->messages()
            ->where('sender_id', '!=', $userId)
            ->where('is_deleted_by_receiver', false)
            ->whereNull('read_at')
            ->count();

        $notifUnread = UserNotification::where('user_id', $userId)
            ->where('from_user_id', $otherUserId)
            ->where('type', 'new_message')
            ->whereNull('read_at')
            ->count();

        return max($directUnread, $notifUnread);
    }
}
