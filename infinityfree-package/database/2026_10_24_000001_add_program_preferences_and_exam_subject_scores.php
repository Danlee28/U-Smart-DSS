<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('applicants', function (Blueprint $table) {
            $table->string('program_third_choice')->nullable()->after('program_second_choice');
            $table->unsignedSmallInteger('exam_english_score')->nullable()->after('profile_photo');
            $table->unsignedSmallInteger('exam_math_score')->nullable()->after('exam_english_score');
            $table->unsignedSmallInteger('exam_science_score')->nullable()->after('exam_math_score');
            $table->unsignedSmallInteger('exam_filipino_score')->nullable()->after('exam_science_score');
        });
    }

    public function down(): void
    {
        Schema::table('applicants', function (Blueprint $table) {
            $table->dropColumn(['program_third_choice', 'exam_english_score', 'exam_math_score', 'exam_science_score', 'exam_filipino_score']);
        });
    }
};
