<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('external_data_sources', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 80)->unique();
            $table->string('name', 190);
            $table->text('description')->nullable();
            $table->string('source_url', 2048);
            $table->string('source_type', 40);
            $table->string('data_category', 80);
            $table->string('retrieval_method', 40);
            $table->string('sync_url', 2048)->nullable();
            $table->json('request_payload')->nullable();
            $table->json('field_mapping')->nullable();
            $table->boolean('enabled')->default(false);
            $table->string('frequency', 20)->default('manual');
            $table->timestamp('last_attempted_at')->nullable();
            $table->timestamp('last_succeeded_at')->nullable();
            $table->string('last_status', 30)->nullable();
            $table->string('last_error_code', 100)->nullable();
            $table->timestamps();
        });

        Schema::create('external_data_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('source_id')->constrained('external_data_sources')->cascadeOnDelete();
            $table->string('dataset_key', 120);
            $table->string('period', 40);
            $table->string('geography', 190)->default('Philippines');
            $table->string('metric', 190);
            $table->decimal('value', 20, 6);
            $table->string('unit', 80)->nullable();
            $table->date('published_at')->nullable();
            $table->timestamp('retrieved_at');
            $table->string('source_attribution', 255);
            $table->string('source_record_url', 2048)->nullable();
            $table->char('fingerprint', 64)->unique();
            $table->json('source_fields')->nullable();
            $table->timestamps();
            $table->index(['dataset_key', 'period']);
            $table->index(['geography', 'metric']);
        });

        Schema::create('external_data_sync_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('source_id')->constrained('external_data_sources')->cascadeOnDelete();
            $table->foreignId('started_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 30);
            $table->unsignedInteger('rows_received')->default(0);
            $table->unsignedInteger('rows_saved')->default(0);
            $table->string('error_code', 100)->nullable();
            $table->timestamp('started_at');
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });

        DB::table('external_data_sources')->insert([
            ['slug'=>'psa-openstat','name'=>'Philippine Statistics Authority OpenSTAT','description'=>'Official statistics portal. Configure a specific documented OpenSTAT dataset endpoint, request, and field mapping before enabling sync.','source_url'=>'https://openstat.psa.gov.ph/','source_type'=>'government','data_category'=>'demographic','retrieval_method'=>'openstat_api','enabled'=>false,'frequency'=>'manual','created_at'=>now(),'updated_at'=>now()],
            ['slug'=>'ched-statistics','name'=>'Commission on Higher Education statistics','description'=>'Official CHED statistics and publications. Import reviewed aggregate CSV data with the published report URL and date.','source_url'=>'https://legacy.ched.gov.ph/statistics/','source_type'=>'government','data_category'=>'higher_education','retrieval_method'=>'manual_csv','enabled'=>false,'frequency'=>'manual','created_at'=>now(),'updated_at'=>now()],
            ['slug'=>'qsu-annual-reports','name'=>'Quirino State University annual reports','description'=>'Official QSU annual reports. Import reviewed aggregate CSV data with the report URL and publication date.','source_url'=>'https://qsu.edu.ph/info/annual-report/','source_type'=>'university','data_category'=>'institutional_context','retrieval_method'=>'manual_csv','enabled'=>false,'frequency'=>'manual','created_at'=>now(),'updated_at'=>now()],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('external_data_sync_runs');
        Schema::dropIfExists('external_data_records');
        Schema::dropIfExists('external_data_sources');
    }
};
