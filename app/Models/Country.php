<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Country extends MasterModel
{
    public function states()
    {
        return $this->hasMany(State::class);
    }
}
