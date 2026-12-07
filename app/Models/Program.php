<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Program extends Model
{
    protected $fillable = ['name', 'code', 'description', 'active', 'minimum_exam_score', 'grade_requirements', 'updated_by'];

    protected function casts(): array
    {
        return ['active' => 'boolean', 'minimum_exam_score' => 'decimal:2', 'grade_requirements' => 'array'];
    }

    public function preferences() { return $this->hasMany(ApplicantProgramPreference::class); }
}
