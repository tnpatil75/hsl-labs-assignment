<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Needed because we create a CONCURRENTLY index later
    public $withinTransaction = false;

    public function up(): void
    {
        // Enums (idempotent)
        DB::statement(<<<'SQL'
        DO $$
        BEGIN
          IF NOT EXISTS (SELECT 1 FROM pg_type WHERE typname = 'provider_type') THEN
            CREATE TYPE provider_type AS ENUM ('organization','individual');
          END IF;
          IF NOT EXISTS (SELECT 1 FROM pg_type WHERE typname = 'record_status') THEN
            CREATE TYPE record_status AS ENUM ('active','inactive');
          END IF;
        END$$;
        SQL);

        // Create table only if it doesn't already exist (idempotent reruns)
        if (!Schema::hasTable('providers')) {
            Schema::create('providers', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->uuid('uuid')->unique('uq_providers_uuid');

                $table->string('name', 200);
                $table->string('code', 64)->nullable(); // business code or short handle

                // start as text, cast to ENUM below
                $table->string('type', 20);
                $table->string('status', 20)->default('active');

                $table->foreignId('owner_user_id')->nullable()
                    ->constrained('users')->cascadeOnUpdate()->nullOnDelete();

                $table->jsonb('meta')->nullable();

                $table->timestampsTz();
                $table->softDeletesTz();

                $table->unique(['type','code'], 'uq_providers_type_code'); // code unique within type
                $table->index(['status'], 'ix_providers_status');
            });
        }

        // Cast to ENUMs safely: drop default -> change type -> set enum default
        DB::statement("ALTER TABLE providers ALTER COLUMN status DROP DEFAULT");
        DB::statement("ALTER TABLE providers ALTER COLUMN type   TYPE provider_type  USING type::provider_type");
        DB::statement("ALTER TABLE providers ALTER COLUMN status TYPE record_status USING status::record_status");
        DB::statement("ALTER TABLE providers ALTER COLUMN status SET DEFAULT 'active'::record_status");

        // Fuzzy search on provider name
        DB::statement("CREATE EXTENSION IF NOT EXISTS pg_trgm");
        DB::statement("
          CREATE INDEX CONCURRENTLY IF NOT EXISTS ix_providers_name_trgm
          ON providers USING gin (name gin_trgm_ops)
        ");
    }

    public function down(): void
    {
        DB::statement("DROP INDEX IF EXISTS ix_providers_name_trgm");
        Schema::dropIfExists('providers');

        // Keep shared enums for reuse elsewhere; do NOT drop record_status here.
        // DB::statement(\"DROP TYPE IF EXISTS provider_type\");
        // DB::statement(\"DROP TYPE IF EXISTS record_status\");
    }
};
