<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
        DO $$
        BEGIN
          IF NOT EXISTS (SELECT 1 FROM pg_type WHERE typname = 'staff_role') THEN
            CREATE TYPE staff_role AS ENUM (
              'frontdesk','nurse','doctor','manager','ops','billing','inventory'
            );
          END IF;
        END$$;
        SQL);

        Schema::create('staff_assignments', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->uuid('uuid')->unique('uq_staff_assignments_uuid');

            $table->foreignId('user_id')
                ->constrained('users')->cascadeOnUpdate()->cascadeOnDelete();

            $table->foreignId('provider_id')
                ->constrained('providers')->cascadeOnUpdate()->cascadeOnDelete();

            $table->string('role', 24); // enum later
            $table->boolean('is_active')->default(true);
            $table->jsonb('meta')->nullable();

            $table->timestampsTz();
            $table->softDeletesTz();

            $table->unique(['provider_id','user_id','role'], 'uq_staff_provider_user_role');
            $table->index(['user_id','is_active'], 'ix_staff_user_active');
        });

        DB::statement("ALTER TABLE staff_assignments ALTER COLUMN role TYPE staff_role USING role::staff_role");
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_assignments');
        DB::statement("DROP TYPE IF EXISTS staff_role");
    }
};
