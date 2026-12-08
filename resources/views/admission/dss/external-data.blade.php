@extends('admission.dss.layout')
@section('title', 'External DSS data')
@section('content')
<div class="page-heading"><div class="page-heading-start"><a class="button back-link" href="/admission/dss">Back</a><h1>External data sources</h1></div></div>
<section class="card"><strong>External data is descriptive context only.</strong> It does not change applicant eligibility, admission standards, or internal DSS recommendations. Only aggregated public data is accepted; never import applicant or other personal information.</section>
@foreach($sources as $source)
<section class="card">
    <h2>{{ $source->name }}</h2><p class="muted">{{ $source->description }}</p>
    <p>Type: {{ $source->source_type }} · Method: {{ $source->retrieval_method }} · Status: {{ $source->last_status ?? 'Not synchronized' }} · Last successful sync: {{ $source->last_succeeded_at?->format('Y-m-d H:i') ?? 'Never' }} · Records: {{ $source->records_count }}</p>
    @if($source->last_error_code)<p class="field-error">Last error code: {{ $source->last_error_code }}</p>@endif
    <form method="post" action="{{ route('admission.dss.external-data.sources.update', $source) }}">
        @csrf @method('put')
        <label for="url-{{ $source->id }}">Official source URL</label><input id="url-{{ $source->id }}" name="source_url" type="url" value="{{ old('source_url', $source->source_url) }}" required>
        @if($source->retrieval_method === 'openstat_api')
            <label for="frequency-{{ $source->id }}">Synchronization frequency</label><select id="frequency-{{ $source->id }}" name="frequency"><option value="manual" @selected($source->frequency==='manual')>Manual only</option><option value="daily" @selected($source->frequency==='daily')>Daily</option><option value="weekly" @selected($source->frequency==='weekly')>Weekly</option></select>
        @else<input type="hidden" name="frequency" value="manual">@endif
        @if($source->retrieval_method === 'openstat_api')
            <label for="sync-url-{{ $source->id }}">Generated OpenSTAT table API URL</label><input id="sync-url-{{ $source->id }}" name="sync_url" type="url" value="{{ old('sync_url', $source->sync_url) }}" placeholder="Use the documented URL for a selected dataset">
            <label for="payload-{{ $source->id }}">OpenSTAT request payload (JSON)</label><textarea id="payload-{{ $source->id }}" name="request_payload" placeholder='{"query":[],"response":{"format":"csv"}}'>{{ old('request_payload', $source->request_payload ? json_encode($source->request_payload, JSON_PRETTY_PRINT) : '') }}</textarea>
            <label for="mapping-{{ $source->id }}">Map canonical fields to exact CSV column names (JSON)</label><textarea id="mapping-{{ $source->id }}" name="field_mapping" placeholder='{"dataset_key":"Dataset","period":"Period","geography":"Geography","metric":"Metric","value":"Value","unit":"Unit","published_at":"Published date"}'>{{ old('field_mapping', $source->field_mapping ? json_encode($source->field_mapping, JSON_PRETTY_PRINT) : '') }}</textarea>
        @endif
        <label><input type="checkbox" name="enabled" value="1" @checked($source->enabled)> Enable this source for administrator sync</label>
        <div class="actions"><button type="submit">Save source settings</button>
        </div>
    </form>
    @if($source->retrieval_method === 'openstat_api' && $source->enabled)
        <form method="post" action="{{ route('admission.dss.external-data.sources.sync', $source) }}">@csrf<button type="submit">Sync configured OpenSTAT dataset</button></form>
    @endif
    @if($source->retrieval_method === 'manual_csv')
        <form method="post" enctype="multipart/form-data" action="{{ route('admission.dss.external-data.sources.import', $source) }}">
            @csrf<label for="csv-{{ $source->id }}">Import reviewed aggregate CSV (up to 5 MB / 5,000 rows)</label><input id="csv-{{ $source->id }}" type="file" name="dataset_file" accept=".csv,text/csv" required>
            <p class="muted">Required headers: dataset_key, period, geography, metric, value, unit, published_at. Import stores only these aggregate fields and attributes them to the source URL above.</p><button type="submit">Validate and import CSV</button>
        </form>
    @endif
</section>
@endforeach
<section class="card"><h2>Imported aggregate observations</h2><p class="muted">These records are shown for context and provenance. No forecasts or eligibility changes are generated from external sources.</p><div class="table-wrap"><table><thead><tr><th>Metric</th><th>Value</th><th>Area</th><th>Period</th><th>Source / published</th><th>Retrieved</th></tr></thead><tbody>
@forelse($records as $record)<tr><td>{{ $record->metric }}<br><span class="muted">{{ $record->dataset_key }}</span></td><td>{{ $record->value }} {{ $record->unit }}</td><td>{{ $record->geography }}</td><td>{{ $record->period }}</td><td><a href="{{ $record->source_record_url }}" rel="noopener noreferrer" target="_blank">{{ $record->source_attribution }}</a><br><span class="muted">Published: {{ $record->published_at?->format('Y-m-d') ?? 'Not supplied' }}</span></td><td>{{ $record->retrieved_at?->format('Y-m-d H:i') }}</td></tr>
@empty<tr><td colspan="6">No external datasets have been imported. Current DSS analysis is based on authorized internal data only.</td></tr>@endforelse
</tbody></table></div>{{ $records->links() }}</section>
@endsection
