<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClassGrade extends Model
{
    protected $table = 'class_grade';

    protected $fillable = [
        'class_name',
        'class_number',
        'school_category',
    ];

    public function subjects(): HasMany
    {
        return $this->hasMany(Subject::class, 'class_grade_id');
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'class_grade_id');
    }
}
