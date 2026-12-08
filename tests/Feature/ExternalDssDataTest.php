<?php

namespace Tests\Feature;

use App\Models\ExternalDataSource;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Mockery;
use Tests\TestCase;

class ExternalDssDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_admission_staff_can_import_aggregated_ched_csv_with_source_attribution(): void
    {
        $staff = User::factory()->create(['role' => 'admission']);
        $source = ExternalDataSource::where('slug', 'ched-statistics')->firstOrFail();
        $csv = "dataset_key,period,geography,metric,value,unit,published_at\nched-hei,2024,Philippines,Total HEIs,100,count,2025-01-01\n";

        $this->actingAs($staff)->post(route('admission.dss.external-data.sources.import', $source), [
            'dataset_file' => UploadedFile::fake()->createWithContent('ched.csv', $csv),
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertDatabaseHas('external_data_records', [
            'source_id' => $source->id, 'dataset_key' => 'ched-hei', 'period' => '2024', 'metric' => 'Total HEIs',
            'source_attribution' => $source->name, 'source_record_url' => $source->source_url,
        ]);
    }

    public function test_invalid_external_dataset_rolls_back_all_rows(): void
    {
        $staff = User::factory()->create(['role' => 'admission']);
        $source = ExternalDataSource::where('slug', 'qsu-annual-reports')->firstOrFail();
        $csv = "dataset_key,period,geography,metric,value,unit,published_at\nqsu,2024,Diffun,Enrolment,100,count,2025-01-01\nqsu,2024,Diffun,Applications,not-a-number,count,2025-01-01\n";

        $this->actingAs($staff)->from('/admission/dss/external-data')->post(route('admission.dss.external-data.sources.import', $source), [
            'dataset_file' => UploadedFile::fake()->createWithContent('qsu.csv', $csv),
        ])->assertRedirect('/admission/dss/external-data')->assertSessionHasErrors('dataset_file');

        $this->assertDatabaseCount('external_data_records', 0);
    }

    public function test_program_chair_cannot_manage_external_sources(): void
    {
        $chair = User::factory()->create(['role' => 'program_chair']);
        $this->actingAs($chair)->get(route('admission.dss.external-data.index'))->assertForbidden();
    }

    public function test_non_approved_source_domains_are_rejected(): void
    {
        $staff = User::factory()->create(['role' => 'admission']);
        $source = ExternalDataSource::where('slug', 'qsu-annual-reports')->firstOrFail();
        $this->actingAs($staff)->put(route('admission.dss.external-data.sources.update', $source), [
            'source_url' => 'https://127.0.0.1/private', 'frequency' => 'manual',
        ])->assertSessionHasErrors('source_url');
    }

    public function test_openstat_http_failure_is_recorded_without_records_or_sensitive_response_body(): void
    {
        Log::spy();
        Http::fake(['openstat.psa.gov.ph/*' => Http::response('private upstream error detail', 503)]);
        $staff = User::factory()->create(['role' => 'admission']);
        $source = ExternalDataSource::where('slug', 'psa-openstat')->firstOrFail();
        $source->update([
            'enabled' => true,
            'sync_url' => 'https://openstat.psa.gov.ph/PXWeb/api/v1/en/test',
            'request_payload' => ['query' => [], 'response' => ['format' => 'csv']],
            'field_mapping' => ['dataset_key' => 'dataset_key', 'period' => 'period', 'geography' => 'geography', 'metric' => 'metric', 'value' => 'value', 'unit' => 'unit', 'published_at' => 'published_at'],
        ]);

        $this->actingAs($staff)->from('/admission/dss/external-data')->post(route('admission.dss.external-data.sources.sync', $source))
            ->assertRedirect('/admission/dss/external-data')->assertSessionHasErrors('source');
        $this->assertDatabaseHas('external_data_sync_runs', ['source_id' => $source->id, 'status' => 'failed', 'error_code' => 'SOURCE_HTTP_503']);
        $this->assertDatabaseCount('external_data_records', 0);
        Log::shouldHaveReceived('warning')->with('External DSS source synchronization failed.', Mockery::on(
            fn (array $context) => $context['source_id'] === $source->id && $context['error_code'] === 'SOURCE_HTTP_503' && !array_key_exists('message', $context)
        ));
    }
}
