<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('applicants', function (Blueprint $table) {
            $table->timestamp('decision_at')->nullable();
            $table->foreignId('decision_by')->nullable()->constrained('users')->nullOnDelete();
        });

        Schema::table('portal_notices', function (Blueprint $table) {
            $table->foreignId('applicant_id')->nullable()->after('user_id')->constrained()->cascadeOnDelete();
            $table->string('status')->nullable()->after('message');
            $table->string('application_reference')->nullable()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('portal_notices', function (Blueprint $table) {
            $table->dropConstrainedForeignId('applicant_id');
            $table->dropColumn(['status', 'application_reference']);
        });

        Schema::table('applicants', function (Blueprint $table) {
            $table->dropConstrainedForeignId('decision_by');
            $table->dropColumn('decision_at');
        });
    }
};
