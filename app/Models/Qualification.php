<?php

namespace App\Models;

class Qualification extends MasterModel
{
    public function educationFields()
    {
        return $this->hasMany(EducationField::class, 'qualification_id')->where('is_active', true)->orderBy('sort_order')->orderBy('name');
    }
}
