<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Enums (idempotent)
        DB::statement(<<<'SQL'
DO $$
BEGIN
  IF NOT EXISTS (SELECT 1 FROM pg_type WHERE typname = 'renewal_status') THEN
    CREATE TYPE renewal_status AS ENUM ('scheduled','in_progress','succeeded','skipped','failed','cancelled');
  END IF;
  IF NOT EXISTS (SELECT 1 FROM pg_type WHERE typname = 'renewal_kind') THEN
    CREATE TYPE renewal_kind AS ENUM ('auto','manual','retry');
  END IF;
END$$;
SQL);

        // Create table if missing (handles partial/failed runs)
        if (!Schema::hasTable('renewal_events')) {
            Schema::create('renewal_events', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->uuid('uuid')->unique('uq_renewal_events_uuid');

                // Context
                $table->foreignId('subscription_id')
                      ->constrained('subscriptions')->cascadeOnUpdate()->cascadeOnDelete();

                // Denormalized for fast filters
                $table->foreignId('patient_id')
                      ->constrained('patients')->cascadeOnUpdate()->cascadeOnDelete();

                $table->foreignId('provider_id')
                      ->constrained('providers')->cascadeOnUpdate()->cascadeOnDelete();

                // Downstream artifacts
                $table->foreignId('order_id')->nullable()
                      ->constrained('orders')->cascadeOnUpdate()->nullOnDelete();

                $table->foreignId('invoice_id')->nullable()
                      ->constrained('invoices')->cascadeOnUpdate()->nullOnDelete();

                // Start as text; we cast to ENUMs below
                $table->string('status', 16)->default('scheduled'); // renewal_status
                $table->string('kind', 16)->default('auto');        // renewal_kind

                $table->unsignedInteger('attempt_no')->default(1);
                $table->unsignedInteger('max_retries')->default(3);

                // Scheduling & execution
                $table->timestampTz('scheduled_for')->nullable();
                $table->timestampTz('started_at')->nullable();
                $table->timestampTz('finished_at')->nullable();
                $table->timestampTz('next_run_at')->nullable();

                // Outcome
                $table->string('error_code', 64)->nullable();
                $table->string('error_message', 400)->nullable();

                $table->jsonb('meta')->nullable();
                $table->timestampsTz();

                // Indexes
                $table->index(['subscription_id','scheduled_for'], 'ix_renewals_sub_scheduled');
                $table->index(['provider_id','status','scheduled_for'], 'ix_renewals_provider_status');
                $table->index(['status','next_run_at'], 'ix_renewals_status_next_run');
            });
        }

        // SAFE ENUM CASTS: drop default → cast → set enum default
        DB::statement("ALTER TABLE renewal_events ALTER COLUMN status DROP DEFAULT");
        DB::statement("ALTER TABLE renewal_events ALTER COLUMN status TYPE renewal_status USING status::renewal_status");
        DB::statement("ALTER TABLE renewal_events ALTER COLUMN status SET DEFAULT 'scheduled'::renewal_status");

        DB::statement("ALTER TABLE renewal_events ALTER COLUMN kind DROP DEFAULT");
        DB::statement("ALTER TABLE renewal_events ALTER COLUMN kind TYPE renewal_kind USING kind::renewal_kind");
        DB::statement("ALTER TABLE renewal_events ALTER COLUMN kind SET DEFAULT 'auto'::renewal_kind");

        // Checks (idempotent)
        DB::statement(<<<'SQL'
DO $$
BEGIN
  IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'ck_renewals_attempt_bounds') THEN
    ALTER TABLE renewal_events
    ADD CONSTRAINT ck_renewals_attempt_bounds
    CHECK (attempt_no >= 1 AND max_retries >= 0) NOT VALID;
    ALTER TABLE renewal_events VALIDATE CONSTRAINT ck_renewals_attempt_bounds;
  END IF;
END$$;
SQL);

        DB::statement(<<<'SQL'
DO $$
BEGIN
  IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'ck_renewals_success_artifacts') THEN
    ALTER TABLE renewal_events
    ADD CONSTRAINT ck_renewals_success_artifacts
    CHECK (
      status <> 'succeeded'
      OR (order_id IS NOT NULL OR invoice_id IS NOT NULL)
    ) NOT VALID;
    ALTER TABLE renewal_events VALIDATE CONSTRAINT ck_renewals_success_artifacts;
  END IF;
END$$;
SQL);

        // Partial unique index to prevent duplicate pending events at the same schedule
        DB::statement(<<<'SQL'
CREATE UNIQUE INDEX IF NOT EXISTS uq_renewals_sub_sched_pending
ON renewal_events (subscription_id, scheduled_for)
WHERE status IN ('scheduled','in_progress');
SQL);
    }

    public function down(): void
    {
        DB::statement("DROP INDEX IF EXISTS uq_renewals_sub_sched_pending");
        DB::statement("ALTER TABLE renewal_events DROP CONSTRAINT IF EXISTS ck_renewals_success_artifacts");
        DB::statement("ALTER TABLE renewal_events DROP CONSTRAINT IF EXISTS ck_renewals_attempt_bounds");
        Schema::dropIfExists('renewal_events');
        // keep renewal_status / renewal_kind enums for reuse
    }
};
