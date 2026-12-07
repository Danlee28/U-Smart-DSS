<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('enrollment_records', function (Blueprint $table) {
            $table->id();
            $table->string('student_name');
            $table->string('student_number')->unique();
            $table->string('email')->nullable();
            $table->string('program');
            $table->string('academic_year')->nullable();
            $table->string('year_level')->nullable();
            $table->string('block_section')->nullable();
            $table->string('status')->default('Draft');
            $table->timestamp('enrolled_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('enrollment_records');
    }
};
