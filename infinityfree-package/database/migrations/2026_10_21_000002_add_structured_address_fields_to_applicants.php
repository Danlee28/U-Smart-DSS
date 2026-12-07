<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('applicants', function (Blueprint $table) {
            $table->string('address_province')->nullable()->after('address_region');
            $table->string('address_city_municipality')->nullable()->after('address_province');
            $table->string('address_barangay')->nullable()->after('address_city_municipality');
            $table->string('address_postal_code', 20)->nullable()->after('address_barangay');
            $table->string('address_country', 100)->nullable()->after('address_postal_code');
        });
    }

    public function down(): void
    {
        Schema::table('applicants', function (Blueprint $table) {
            $table->dropColumn([
                'address_province',
                'address_city_municipality',
                'address_barangay',
                'address_postal_code',
                'address_country',
            ]);
        });
    }
};
