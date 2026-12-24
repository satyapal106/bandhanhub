<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProfileVisitor extends Model
{
    protected $table    = 'profile_visitors';
    protected $fillable = ['visitor_id', 'profile_owner_id', 'visited_at'];
    protected $casts    = ['visited_at' => 'datetime'];

    public function visitor()      { return $this->belongsTo(User::class, 'visitor_id'); }
    public function profileOwner() { return $this->belongsTo(User::class, 'profile_owner_id'); }
}
