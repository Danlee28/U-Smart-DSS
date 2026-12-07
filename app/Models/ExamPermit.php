<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ExamPermit extends Model
{
    protected $fillable = ['applicant_id','permit_number','exam_date','exam_time','room','status','decision_note','requested_at','reviewed_by'];
    protected $casts = ['exam_date' => 'date','requested_at' => 'datetime'];
    public function applicant() { return $this->belongsTo(Applicant::class); }
}
