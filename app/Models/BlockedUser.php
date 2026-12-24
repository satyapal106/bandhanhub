<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BlockedUser extends Model
{
    protected $table    = 'blocked_users';
    protected $fillable = ['user_id', 'blocked_id'];

    public function user()        { return $this->belongsTo(User::class); }
    public function blockedUser() { return $this->belongsTo(User::class, 'blocked_id'); }
}
