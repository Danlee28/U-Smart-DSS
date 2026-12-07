<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('applicants', function (Blueprint $table) {
            $table->string('student_number')->nullable()->unique();
            $table->string('year_level')->nullable();
            $table->string('academic_year')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('applicants', function (Blueprint $table) {
            $table->dropUnique(['student_number']);
            $table->dropColumn(['student_number', 'year_level', 'academic_year']);
        });
    }
};
