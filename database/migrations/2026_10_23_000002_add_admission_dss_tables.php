<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('applicant_program_preferences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('applicant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('program_id')->constrained()->restrictOnDelete();
            $table->unsignedTinyInteger('rank');
            $table->timestamps();
            $table->unique(['applicant_id', 'rank']);
            $table->unique(['applicant_id', 'program_id']);
        });

        Schema::table('applicants', function (Blueprint $table) {
            $table->json('academic_grades')->nullable();
            $table->timestamp('academic_grades_verified_at')->nullable();
            $table->foreignId('academic_grades_verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('exam_verified_at')->nullable();
            $table->foreignId('exam_verified_by')->nullable()->constrained('users')->nullOnDelete();
        });

        Schema::create('admission_evaluations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('applicant_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->string('status')->default('Incomplete Evaluation');
            $table->json('results');
            $table->string('recommended_program')->nullable();
            $table->text('admin_next_steps')->nullable();
            $table->foreignId('evaluated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('evaluated_at')->nullable();
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->index(['applicant_id', 'published_at']);
            $table->unique(['applicant_id', 'version']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admission_evaluations');
        Schema::table('applicants', function (Blueprint $table) {
            $table->dropConstrainedForeignId('exam_verified_by');
            $table->dropConstrainedForeignId('academic_grades_verified_by');
            $table->dropColumn(['academic_grades', 'academic_grades_verified_at', 'exam_verified_at']);
        });
        Schema::dropIfExists('applicant_program_preferences');
    }
};
