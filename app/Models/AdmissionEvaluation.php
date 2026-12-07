<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdmissionEvaluation extends Model
{
    protected $fillable = ['applicant_id', 'version', 'status', 'results', 'recommended_program', 'admin_next_steps', 'evaluated_by', 'evaluated_at', 'published_by', 'published_at'];
    protected function casts(): array { return ['results' => 'array', 'evaluated_at' => 'datetime', 'published_at' => 'datetime']; }
    public function applicant() { return $this->belongsTo(Applicant::class); }
    public function evaluatedBy() { return $this->belongsTo(User::class, 'evaluated_by'); }
    public function publishedBy() { return $this->belongsTo(User::class, 'published_by'); }
}
