<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Message extends Model
{
    protected $fillable = [
        'conversation_id', 'sender_id', 'reply_to_id', 'body', 'attachment',
        'attachment_type', 'read_at', 'is_deleted_by_sender', 'is_deleted_by_receiver',
    ];
    protected $casts = [
        'read_at'                  => 'datetime',
        'is_deleted_by_sender'     => 'boolean',
        'is_deleted_by_receiver'   => 'boolean',
    ];
    protected $appends = ['attachment_url', 'is_read'];

    public function conversation() { return $this->belongsTo(Conversation::class); }
    public function sender()       { return $this->belongsTo(User::class, 'sender_id'); }
    public function replyTo()      { return $this->belongsTo(Message::class, 'reply_to_id'); }

    public function isRead(): bool { return $this->read_at !== null; }

    public function getIsReadAttribute(): bool
    {
        return $this->read_at !== null;
    }

    public function getAttachmentUrlAttribute(): ?string
    {
        return $this->attachment ? route('chat.attachment', $this->id) : null;
    }
}
