<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExternalDataRecord extends Model
{
    protected $fillable = ['source_id', 'dataset_key', 'period', 'geography', 'metric', 'value', 'unit', 'published_at', 'retrieved_at', 'source_attribution', 'source_record_url', 'fingerprint', 'source_fields'];
    protected function casts(): array { return ['value' => 'decimal:6', 'published_at' => 'date', 'retrieved_at' => 'datetime', 'source_fields' => 'array']; }
    public function source() { return $this->belongsTo(ExternalDataSource::class, 'source_id'); }
}
