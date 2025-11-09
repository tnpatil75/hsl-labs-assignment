<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('patients', function (Blueprint $table) {
            // Shipping address fields (all nullable for backward compatibility)
            $table->string('ship_line1', 255)->nullable();
            $table->string('ship_line2', 255)->nullable();
            $table->string('ship_city', 120)->nullable();
            $table->string('ship_state', 120)->nullable();
            $table->string('ship_postal_code', 32)->nullable();
            $table->char('ship_country_code', 2)->nullable()->comment('ISO-3166-1 alpha-2, e.g. IN, US');

            // Optional quick lookup index
            $table->index(['ship_postal_code', 'ship_country_code'], 'idx_patients_ship_postal_country');
        });
    }

    public function down(): void
    {
        Schema::table('patients', function (Blueprint $table) {
            $table->dropIndex('idx_patients_ship_postal_country');

            $table->dropColumn([
                'ship_line1',
                'ship_line2',
                'ship_city',
                'ship_state',
                'ship_postal_code',
                'ship_country_code',
            ]);
        });
    }
};
