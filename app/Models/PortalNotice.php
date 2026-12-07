<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class PortalNotice extends Model
{
    protected $fillable = ['user_id','applicant_id','title','message','status','application_reference','read_at'];
    protected $casts = ['read_at'=>'datetime'];
}
