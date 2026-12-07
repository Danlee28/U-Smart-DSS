<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Applicant extends Model
{
    protected $fillable = ['user_id','phone','address','address_region','address_province','address_city_municipality','address_barangay','address_purok','address_postal_code','address_country','birth_date','gender','program','program_second_choice','program_third_choice','family_background','education_history','education_history_detail','f2_data','f2_submitted_at','profile_photo','enrollment_assessment_photo','exam_english_score','exam_math_score','exam_science_score','exam_filipino_score','exam_score','exam_rating','rank','recommendation','status','enrollment_status','enrolled_at','student_number','year_level','academic_year','block_section','exam_completed_at','decision_note','decision_at','decision_by'];
    protected $casts = ['f2_data' => 'array', 'exam_completed_at' => 'datetime', 'f2_submitted_at' => 'datetime', 'enrolled_at' => 'datetime', 'decision_at' => 'datetime'];
    public function user() { return $this->belongsTo(User::class); }
    public function documents() { return $this->hasMany(Requirement::class); }
    public function permits() { return $this->hasMany(ExamPermit::class); }
    public function programPreferences() { return $this->hasMany(ApplicantProgramPreference::class)->orderBy('rank'); }
    public function admissionEvaluations() { return $this->hasMany(AdmissionEvaluation::class)->latest('version'); }
    public function latestAdmissionEvaluation() { return $this->hasOne(AdmissionEvaluation::class)->latestOfMany('version'); }
    public function examVerifiedBy() { return $this->belongsTo(User::class, 'exam_verified_by'); }
    public function academicGradesVerifiedBy() { return $this->belongsTo(User::class, 'academic_grades_verified_by'); }
}
