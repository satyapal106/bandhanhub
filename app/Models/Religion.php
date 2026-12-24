<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Religion extends MasterModel
{
    public function communities()
    {
        return $this->hasMany(Community::class)->orderBy('sort_order')->orderBy('name');
    }
}

