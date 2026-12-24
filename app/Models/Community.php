<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Community extends MasterModel
{
    public function religion()
    {
        return $this->belongsTo(Religion::class);
    }
}

