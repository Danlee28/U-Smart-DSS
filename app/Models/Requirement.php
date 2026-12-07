<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Requirement extends Model
{
    protected $fillable = ['applicant_id','type','path','original_name','size','status','review_reason','reviewed_by','reviewed_at'];
    protected $casts = ['reviewed_at' => 'datetime'];
    public function applicant() { return $this->belongsTo(Applicant::class); }
}
