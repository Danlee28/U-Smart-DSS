<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void { Schema::table('applicants', function (Blueprint $table) { $table->string('block_section')->nullable()->after('enrollment_status'); }); }
    public function down(): void { Schema::table('applicants', function (Blueprint $table) { $table->dropColumn('block_section'); }); }
};
