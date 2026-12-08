<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExternalDataSyncRun extends Model
{
    protected $fillable = ['source_id', 'started_by', 'status', 'rows_received', 'rows_saved', 'error_code', 'started_at', 'finished_at'];
    protected function casts(): array { return ['started_at' => 'datetime', 'finished_at' => 'datetime']; }
    public function source() { return $this->belongsTo(ExternalDataSource::class, 'source_id'); }
}
