<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('staff_assignments', function (Blueprint $table) {
            if (! Schema::hasColumn('staff_assignments', 'location_id')) {
                $table->foreignId('location_id')
                    ->nullable()
                    ->after('provider_id')
                    ->constrained('locations')
                    ->cascadeOnUpdate()
                    ->nullOnDelete(); 
                    // nullOnDelete() ensures record isn’t deleted if a location is removed
            }
        });
    }

    public function down(): void
    {
        Schema::table('staff_assignments', function (Blueprint $table) {
            if (Schema::hasColumn('staff_assignments', 'location_id')) {
                $table->dropConstrainedForeignId('location_id');
            }
        });
    }
};
