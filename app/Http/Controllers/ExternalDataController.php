<?php

namespace App\Http\Controllers;

use App\Models\ExternalDataRecord;
use App\Models\ExternalDataSource;
use App\Models\ExternalDataSyncRun;
use Illuminate\Database\QueryException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class ExternalDataController extends Controller
{
    private const CANONICAL_FIELDS = ['dataset_key', 'period', 'geography', 'metric', 'value', 'unit', 'published_at'];

    private function authorizeManager(): void
    {
        abort_unless(in_array(auth()->user()?->role, ['admission', 'admin'], true), 403);
    }

    public function index()
    {
        $this->authorizeManager();
        $sources = ExternalDataSource::withCount('records')->with('syncRuns')->orderBy('name')->get();
        $records = ExternalDataRecord::with('source')->latest('retrieved_at')->paginate(30);
        return view('admission.dss.external-data', compact('sources', 'records'));
    }

    public function update(Request $request, ExternalDataSource $source)
    {
        $this->authorizeManager();
        $data = $request->validate([
            'source_url' => ['required', 'url', 'max:2048'],
            'enabled' => ['nullable', 'boolean'],
            'frequency' => ['required', 'in:manual,daily,weekly'],
            'sync_url' => ['nullable', 'url', 'max:2048'],
            'request_payload' => ['nullable', 'json', 'max:10000'],
            'field_mapping' => ['nullable', 'json', 'max:3000'],
        ]);
        $this->assertApprovedHttpsUrl($data['source_url']);
        if ($source->retrieval_method === 'openstat_api' && !empty($data['sync_url'])) {
            $this->assertApprovedHttpsUrl($data['sync_url']);
            $mapping = json_decode($data['field_mapping'] ?? '', true);
            if (!is_array($mapping) || array_diff(self::CANONICAL_FIELDS, array_keys($mapping)) || collect($mapping)->contains(fn ($value) => !is_string($value) || strlen($value) > 100)) {
                throw ValidationException::withMessages(['field_mapping' => 'Provide a JSON object mapping each canonical field to an exact CSV header.']);
            }
            $payload = json_decode($data['request_payload'] ?? '', true);
            if ($this->containsCredentialKey($payload)) {
                throw ValidationException::withMessages(['request_payload' => 'Do not store credentials or API secrets in the request payload.']);
            }
        }

        $source->update([
            'source_url' => $data['source_url'],
            'sync_url' => $data['sync_url'] ?? null,
            'request_payload' => isset($data['request_payload']) ? json_decode($data['request_payload'], true) : null,
            'field_mapping' => isset($data['field_mapping']) ? json_decode($data['field_mapping'], true) : null,
            'enabled' => $request->boolean('enabled'),
            'frequency' => $data['frequency'],
        ]);
        return back()->with('success', 'External source settings saved.');
    }

    public function importCsv(Request $request, ExternalDataSource $source)
    {
        $this->authorizeManager();
        abort_unless($source->retrieval_method === 'manual_csv', 404);
        $data = $request->validate(['dataset_file' => ['required', 'file', 'mimes:csv,txt', 'max:5120']]);
        $handle = fopen($data['dataset_file']->getRealPath(), 'rb');
        abort_unless($handle, 422, 'The CSV could not be read.');
        try {
            $headers = fgetcsv($handle);
            $this->validateHeaders($headers);
            $result = $this->saveCsvRows($source, $headers, $handle, auth()->id());
            return back()->with('success', "Imported {$result['saved']} aggregate records ({$result['received']} rows checked). Existing identical records were skipped.");
        } catch (\Throwable $exception) {
            $this->logSyncFailure($source, auth()->id(), $exception);
            if ($exception instanceof ValidationException) throw $exception;
            return back()->withErrors(['dataset_file' => 'The import failed and no partial records were saved. Review the CSV and try again.']);
        } finally {
            fclose($handle);
        }
    }

    public function synchronize(ExternalDataSource $source)
    {
        $this->authorizeManager();
        try {
            $csv = $this->syncOpenStat($source, auth()->id());
            return back()->with('success', "OpenSTAT sync saved {$csv['saved']} new aggregate records.");
        } catch (\Throwable $exception) {
            return back()->withErrors(['source' => 'The source sync failed. No partial import was kept. Check the sync status and server log.']);
        }
    }

    public function synchronizeScheduledSources(): int
    {
        $count = 0;
        foreach (ExternalDataSource::query()->where('enabled', true)->where('retrieval_method', 'openstat_api')->whereIn('frequency', ['daily', 'weekly'])->get() as $source) {
            $cutoff = $source->frequency === 'daily' ? now()->startOfDay() : now()->subWeek();
            if ($source->last_succeeded_at && $source->last_succeeded_at->greaterThanOrEqualTo($cutoff)) continue;
            try {
                $this->syncOpenStat($source, null);
                $count++;
            } catch (\Throwable) {
                // The sync method records the error code and safe diagnostic log.
            }
        }
        return $count;
    }

    private function syncOpenStat(ExternalDataSource $source, ?int $actorId): array
    {
        if ($source->retrieval_method !== 'openstat_api' || !$source->enabled) throw new \RuntimeException('SOURCE_DISABLED');
        if (!$source->sync_url || !$source->field_mapping || !is_array($source->request_payload)) {
            throw new \RuntimeException('SOURCE_NOT_CONFIGURED');
        }
        $this->assertApprovedHttpsUrl($source->sync_url);
        $run = ExternalDataSyncRun::create(['source_id' => $source->id, 'started_by' => $actorId, 'status' => 'running', 'started_at' => now()]);
        $source->update(['last_attempted_at' => now(), 'last_status' => 'running', 'last_error_code' => null]);

        try {
            // OpenSTAT documents POST requests to a generated table endpoint with CSV output.
            // Redirects are disabled to prevent SSRF through endpoint redirects.
            $response = Http::retry(2, 500)->timeout(25)->connectTimeout(5)->withOptions(['allow_redirects' => false])->accept('text/csv')->post($source->sync_url, $source->request_payload);
            if (!$response->successful() || strlen($response->body()) > 5 * 1024 * 1024) {
                throw new \RuntimeException('SOURCE_HTTP_'.$response->status());
            }
            $tmp = fopen('php://temp', 'w+b');
            fwrite($tmp, $response->body());
            rewind($tmp);
            $headers = fgetcsv($tmp);
            $mapping = $source->field_mapping;
            $this->validateMappedHeaders($headers, $mapping);
            $csv = $this->saveCsvRows($source, $headers, $tmp, $actorId, $mapping);
            fclose($tmp);
            $run->update(['status' => 'succeeded', 'rows_received' => $csv['received'], 'rows_saved' => $csv['saved'], 'finished_at' => now()]);
            $source->update(['last_succeeded_at' => now(), 'last_status' => 'succeeded', 'last_error_code' => null]);
            return $csv;
        } catch (\Throwable $exception) {
            $code = match (true) {
                $exception instanceof ConnectionException => 'SOURCE_CONNECTION_FAILED',
                $exception instanceof QueryException => 'DB_SQLSTATE_'.($exception->errorInfo[0] ?? 'UNKNOWN'),
                $exception instanceof ValidationException => 'DATA_VALIDATION_FAILED',
                $exception instanceof \RuntimeException && preg_match('/^SOURCE_HTTP_\d{3}$/', $exception->getMessage()) === 1 => $exception->getMessage(),
                default => 'SOURCE_SYNC_FAILED',
            };
            Log::warning('External DSS source synchronization failed.', ['source_id' => $source->id, 'sync_run_id' => $run->id, 'error_code' => $code, 'exception' => get_class($exception)]);
            try {
                $run->update(['status' => 'failed', 'error_code' => $code, 'finished_at' => now()]);
                $source->update(['last_status' => 'failed', 'last_error_code' => $code]);
            } catch (\Throwable $statusException) {
                Log::error('External DSS source failure status could not be persisted.', ['source_id' => $source->id, 'sync_run_id' => $run->id, 'exception' => get_class($statusException), 'error_code' => $statusException->getCode()]);
            }
            throw $exception;
        }
    }

    private function saveCsvRows(ExternalDataSource $source, array|false $headers, $handle, ?int $actorId, ?array $mapping = null): array
    {
        $this->validateHeaders($headers, $mapping);
        $indexes = array_flip(array_map('trim', $headers));
        $rows = [];
        while (($row = fgetcsv($handle)) !== false) {
            if ($row === [null] || $row === []) continue;
            if (count($rows) >= 5000) throw ValidationException::withMessages(['dataset_file' => 'A dataset may contain at most 5,000 records.']);
            $value = [];
            foreach (self::CANONICAL_FIELDS as $field) {
                $header = $mapping[$field] ?? $field;
                $value[$field] = trim((string) ($row[$indexes[$header] ?? -1] ?? ''));
            }
            if ($value['dataset_key'] === '' || $value['period'] === '' || $value['metric'] === '' || $value['value'] === '' || !is_numeric($value['value'])) {
                throw ValidationException::withMessages(['dataset_file' => 'Each row needs a dataset key, period, metric, and numeric value. No records were saved.']);
            }
            if (strlen($value['dataset_key']) > 120 || strlen($value['period']) > 40 || strlen($value['metric']) > 190 || strlen($value['geography']) > 190 || strlen($value['unit']) > 80) {
                throw ValidationException::withMessages(['dataset_file' => 'A row exceeds the supported field limits.']);
            }
            if ($value['published_at'] !== '' && (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $value['published_at']) || date('Y-m-d', strtotime($value['published_at']) ?: 0) !== $value['published_at'])) {
                throw ValidationException::withMessages(['dataset_file' => 'Publication dates must be valid dates.']);
            }
            $value['geography'] = $value['geography'] ?: 'Philippines';
            $rows[] = $value;
        }
        $saved = 0;
        DB::transaction(function () use ($source, $rows, &$saved): void {
            foreach ($rows as $row) {
                $fingerprint = hash('sha256', implode("\0", [$source->id, $row['dataset_key'], $row['period'], $row['geography'], $row['metric'], $row['value'], $row['unit']]));
                $created = ExternalDataRecord::query()->firstOrCreate(['fingerprint' => $fingerprint], [
                    'source_id' => $source->id, 'dataset_key' => $row['dataset_key'], 'period' => $row['period'], 'geography' => $row['geography'],
                    'metric' => $row['metric'], 'value' => $row['value'], 'unit' => $row['unit'] ?: null,
                    'published_at' => $row['published_at'] ?: null, 'retrieved_at' => now(), 'source_attribution' => $source->name,
                    'source_record_url' => $source->source_url,
                    'source_fields' => array_intersect_key($row, array_flip(self::CANONICAL_FIELDS)),
                ]);
                if ($created->wasRecentlyCreated) $saved++;
            }
        });
        $source->update(['last_attempted_at' => now(), 'last_succeeded_at' => now(), 'last_status' => 'succeeded', 'last_error_code' => null]);
        if ($source->retrieval_method === 'manual_csv') {
            ExternalDataSyncRun::create(['source_id' => $source->id, 'started_by' => $actorId, 'status' => 'succeeded', 'rows_received' => count($rows), 'rows_saved' => $saved, 'started_at' => now(), 'finished_at' => now()]);
        }
        return ['received' => count($rows), 'saved' => $saved];
    }

    private function validateHeaders(array|false $headers, ?array $mapping = null): void
    {
        if (!$headers || count($headers) > 20) throw ValidationException::withMessages(['dataset_file' => 'The CSV header row is missing or invalid.']);
        $headers = array_map('trim', $headers);
        $expected = $mapping ? array_values($mapping) : self::CANONICAL_FIELDS;
        if (count($headers) !== count(array_unique($headers)) || array_diff($expected, $headers) || (!$mapping && array_diff($headers, self::CANONICAL_FIELDS))) {
            throw ValidationException::withMessages(['dataset_file' => 'CSV headers must contain only the required aggregate data columns.']);
        }
    }

    private function validateMappedHeaders(array|false $headers, array $mapping): void { $this->validateHeaders($headers, $mapping); }

    private function assertApprovedHttpsUrl(string $url): void
    {
        $parts = parse_url($url);
        $host = strtolower($parts['host'] ?? '');
        $approved = ['openstat.psa.gov.ph', 'psa.gov.ph', 'ched.gov.ph', 'qsu.edu.ph', 'data.gov.ph'];
        $isApproved = collect($approved)->contains(fn ($domain) => $host === $domain || str_ends_with($host, '.'.$domain));
        parse_str($parts['query'] ?? '', $query);
        $hasCredentialQuery = $this->containsCredentialKey($query);
        if (($parts['scheme'] ?? '') !== 'https' || !$isApproved || isset($parts['user']) || isset($parts['pass']) || $hasCredentialQuery || (isset($parts['port']) && $parts['port'] !== 443)) {
            throw ValidationException::withMessages(['source_url' => 'Only HTTPS URLs on approved PSA, CHED, QSU, or Philippine open-data domains are allowed.']);
        }
    }

    private function containsCredentialKey(mixed $value): bool
    {
        if (!is_array($value)) return false;
        foreach ($value as $key => $child) {
            if (is_string($key) && preg_match('/password|secret|token|api[_-]?key|authorization/i', $key)) return true;
            if ($this->containsCredentialKey($child)) return true;
        }
        return false;
    }

    private function logSyncFailure(ExternalDataSource $source, ?int $actorId, \Throwable $exception): void
    {
        $code = $exception instanceof QueryException ? ($exception->errorInfo[0] ?? 'DB_QUERY_FAILED') : 'IMPORT_FAILED';
        Log::warning('External DSS dataset import failed.', ['source_id' => $source->id, 'error_code' => $code, 'exception' => get_class($exception)]);
        try {
            ExternalDataSyncRun::create(['source_id' => $source->id, 'started_by' => $actorId, 'status' => 'failed', 'error_code' => $code, 'started_at' => now(), 'finished_at' => now()]);
            $source->update(['last_attempted_at' => now(), 'last_status' => 'failed', 'last_error_code' => $code]);
        } catch (\Throwable $statusException) {
            Log::error('External DSS import failure status could not be persisted.', ['source_id' => $source->id, 'exception' => get_class($statusException), 'error_code' => $statusException->getCode()]);
        }
    }
}
