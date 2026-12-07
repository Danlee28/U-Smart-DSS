<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EnrollmentRecord extends Model
{
    protected $fillable = [
        'student_name', 'student_number', 'email', 'program',
        'academic_year', 'year_level', 'semester', 'block_section', 'status', 'enrolled_at',
    ];

    protected $casts = ['enrolled_at' => 'datetime'];
}
