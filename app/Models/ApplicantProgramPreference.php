<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApplicantProgramPreference extends Model
{
    protected $fillable = ['applicant_id', 'program_id', 'rank'];
    public function program() { return $this->belongsTo(Program::class); }
    public function applicant() { return $this->belongsTo(Applicant::class); }
}
