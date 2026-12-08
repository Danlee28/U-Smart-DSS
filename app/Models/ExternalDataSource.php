<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExternalDataSource extends Model
{
    protected $fillable = ['name', 'description', 'source_url', 'source_type', 'data_category', 'retrieval_method', 'sync_url', 'request_payload', 'field_mapping', 'enabled', 'frequency', 'last_attempted_at', 'last_succeeded_at', 'last_status', 'last_error_code'];
    protected function casts(): array { return ['request_payload' => 'array', 'field_mapping' => 'array', 'enabled' => 'boolean', 'last_attempted_at' => 'datetime', 'last_succeeded_at' => 'datetime']; }
    public function records() { return $this->hasMany(ExternalDataRecord::class, 'source_id'); }
    public function syncRuns() { return $this->hasMany(ExternalDataSyncRun::class, 'source_id'); }
}
