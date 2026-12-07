<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('student')->after('password');
            $table->timestamp('privacy_accepted_at')->nullable()->after('role');
        });
        Schema::create('applicants', function (Blueprint $table) {
            $table->id(); $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('phone')->nullable(); $table->text('address')->nullable(); $table->date('birth_date')->nullable(); $table->string('gender')->nullable();
            $table->string('program')->nullable(); $table->text('family_background')->nullable(); $table->text('education_history')->nullable(); $table->json('f2_data')->nullable(); $table->timestamp('f2_submitted_at')->nullable(); $table->string('profile_photo')->nullable();
            $table->decimal('exam_score',8,2)->nullable(); $table->string('exam_rating')->nullable(); $table->unsignedInteger('rank')->nullable(); $table->text('recommendation')->nullable();
            $table->string('status')->default('Application started'); $table->string('enrollment_status')->default('Not started'); $table->timestamp('exam_completed_at')->nullable(); $table->text('decision_note')->nullable(); $table->timestamps();
        });
        Schema::create('requirements', function (Blueprint $table) {
            $table->id(); $table->foreignId('applicant_id')->constrained()->cascadeOnDelete(); $table->string('type'); $table->string('path'); $table->string('original_name'); $table->unsignedBigInteger('size');
            $table->string('status')->default('Pending'); $table->text('review_reason')->nullable(); $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete(); $table->timestamp('reviewed_at')->nullable(); $table->timestamps();
        });
        Schema::create('exam_permits', function (Blueprint $table) {
            $table->id(); $table->foreignId('applicant_id')->constrained()->cascadeOnDelete(); $table->string('permit_number')->unique(); $table->date('exam_date')->nullable(); $table->string('exam_time')->nullable(); $table->string('room')->nullable();
            $table->string('status')->default('Pending'); $table->text('decision_note')->nullable(); $table->timestamp('requested_at'); $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete(); $table->timestamps();
        });
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id(); $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); $table->string('action'); $table->text('details')->nullable(); $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('activity_logs'); Schema::dropIfExists('exam_permits'); Schema::dropIfExists('requirements'); Schema::dropIfExists('applicants'); Schema::table('users', function(Blueprint $table) { $table->dropColumn(['role','privacy_accepted_at']); }); }
};
