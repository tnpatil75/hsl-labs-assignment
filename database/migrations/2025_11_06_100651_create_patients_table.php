<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Ensure enums exist
        DB::statement(<<<'SQL'
        DO $$
        BEGIN
          IF NOT EXISTS (SELECT 1 FROM pg_type WHERE typname = 'gender_type') THEN
            CREATE TYPE gender_type AS ENUM ('male','female','other','unknown');
          END IF;
          IF NOT EXISTS (SELECT 1 FROM pg_type WHERE typname = 'record_status') THEN
            CREATE TYPE record_status AS ENUM ('active','inactive');
          END IF;
        END$$;
        SQL);

        // Create table if not already present (handles partial runs)
        if (!Schema::hasTable('patients')) {
            Schema::create('patients', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->uuid('uuid')->unique('uq_patients_uuid');

                // link to users (1–1)
                $table->foreignId('user_id')->unique('uq_patients_user')
                    ->constrained('users')->cascadeOnUpdate()->cascadeOnDelete();

                // primary provider (optional)
                $table->foreignId('primary_provider_id')->nullable()
                    ->constrained('providers')->cascadeOnUpdate()->nullOnDelete();

                // business code unique within provider
                $table->string('code', 64)->nullable();

                $table->date('dob')->nullable();

                // start as text; cast to enums below
                $table->string('gender', 12)->default('unknown');
                $table->string('status', 20)->default('active');

                $table->jsonb('meta')->nullable();
                $table->timestampsTz();
                $table->softDeletesTz();

                $table->unique(['primary_provider_id','code'], 'uq_patients_provider_code');
                $table->index(['status'], 'ix_patients_status');
            });
        }

        // --- Safely cast text columns to ENUMs (drop default -> cast -> set enum default)
        // gender
        DB::statement("ALTER TABLE patients ALTER COLUMN gender DROP DEFAULT");
        DB::statement("ALTER TABLE patients ALTER COLUMN gender TYPE gender_type USING gender::gender_type");
        DB::statement("ALTER TABLE patients ALTER COLUMN gender SET DEFAULT 'unknown'::gender_type");

        // status
        DB::statement("ALTER TABLE patients ALTER COLUMN status DROP DEFAULT");
        DB::statement("ALTER TABLE patients ALTER COLUMN status TYPE record_status USING status::record_status");
        DB::statement("ALTER TABLE patients ALTER COLUMN status SET DEFAULT 'active'::record_status");
    }

    public function down(): void
    {
        Schema::dropIfExists('patients');
        // Keep enums for reuse elsewhere
        // DB::statement("DROP TYPE IF EXISTS gender_type");
        // DB::statement("DROP TYPE IF EXISTS record_status");
    }
};
