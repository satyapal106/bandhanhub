<?php

namespace App\Models;

class EducationField extends MasterModel
{
    protected $fillable = ['qualification_id', 'name', 'is_active', 'sort_order', 'created_by', 'updated_by'];

    public function qualification()
    {
        return $this->belongsTo(Qualification::class, 'qualification_id');
    }
}
