<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('locations', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->uuid('uuid')->unique('uq_locations_uuid');

            $table->foreignId('provider_id')
                ->constrained('providers')->cascadeOnUpdate()->cascadeOnDelete();

            $table->string('name', 160);
            $table->string('line1', 200);
            $table->string('line2', 200)->nullable();
            $table->string('city', 120);
            $table->string('state', 120)->nullable();
            $table->string('postal_code', 32)->nullable();
            $table->string('country', 2)->default('IN');

            $table->decimal('lat', 9, 6)->nullable();
            $table->decimal('lng', 9, 6)->nullable();

            $table->jsonb('meta')->nullable();

            $table->timestampsTz();
            $table->softDeletesTz();

            $table->unique(['provider_id','name'], 'uq_locations_provider_name');
            $table->index(['city','state'], 'ix_locations_city_state');
            $table->index(['lat','lng'], 'ix_locations_lat_lng');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('locations');
    }
};
