<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Enums + extension (idempotent)
        DB::statement(<<<'SQL'
        DO $$
        BEGIN
          IF NOT EXISTS (SELECT 1 FROM pg_type WHERE typname = 'subscription_status') THEN
            CREATE TYPE subscription_status AS ENUM ('scheduled','active','paused','cancelled','completed','expired');
          END IF;
        END$$;
        SQL);
        DB::statement("CREATE EXTENSION IF NOT EXISTS btree_gist");

        // Create table if not present (handles partial runs)
        if (!Schema::hasTable('subscriptions')) {
            Schema::create('subscriptions', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->uuid('uuid')->unique('uq_subscriptions_uuid');

                // Ownership / relationships
                $table->foreignId('patient_id')
                    ->constrained('patients')->cascadeOnUpdate()->cascadeOnDelete();

                $table->foreignId('product_id')
                    ->constrained('products')->cascadeOnUpdate()->cascadeOnDelete();

                $table->foreignId('provider_id')->nullable()
                    ->constrained('providers')->cascadeOnUpdate()->nullOnDelete();

                // Surgery anchor + configuration
                $table->date('surgery_date');
                $table->unsignedSmallInteger('preop_offset_days')->default(10);
                $table->unsignedSmallInteger('duration_months');   // 4..12
                $table->unsignedSmallInteger('cadence_months')->default(1);

                // Dates computed by trigger
                $table->date('start_date')->nullable();
                $table->date('end_date')->nullable();

                // Status + control flags (start as text; cast to enum below)
                $table->string('status', 20)->default('scheduled');
                $table->boolean('auto_renew')->default(true);
                $table->boolean('notifications_enabled')->default(true);

                // Optional default discount for generated orders
                $table->string('discount_type', 16)->nullable();       // 'fixed' | 'percentage'
                $table->bigInteger('discount_value_cents')->nullable();
                $table->integer('discount_value_bps')->nullable();     // 0..10000

                // Operational fields
                $table->date('next_renewal_at')->nullable();
                $table->date('last_renewed_at')->nullable();
                $table->date('completed_at')->nullable();
                $table->jsonb('meta')->nullable();

                // NOTE: Laravel has no $table->daterange(). We'll add 'period' via raw SQL below.
                $table->timestampsTz();

                // Helpful indexes
                $table->index(['patient_id', 'product_id'], 'ix_subscriptions_patient_product');
                $table->index(['status'], 'ix_subscriptions_status');
                $table->index(['next_renewal_at'], 'ix_subscriptions_next_renewal_at');
                $table->index(['start_date'], 'ix_subscriptions_start_date');
            });
        }

        // Add 'period' daterange column if missing (raw SQL)
        if (!Schema::hasColumn('subscriptions', 'period')) {
            DB::statement("ALTER TABLE subscriptions ADD COLUMN period daterange");
        }

        // --- SAFE ENUM CAST: drop default -> cast -> set enum default
        DB::statement("ALTER TABLE subscriptions ALTER COLUMN status DROP DEFAULT");
        DB::statement("ALTER TABLE subscriptions ALTER COLUMN status TYPE subscription_status USING status::subscription_status");
        DB::statement("ALTER TABLE subscriptions ALTER COLUMN status SET DEFAULT 'scheduled'::subscription_status");

        // --- Integrity checks (idempotent) ---
        DB::statement("
          DO $$
          BEGIN
            IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'ck_subscriptions_duration_bounds') THEN
              ALTER TABLE subscriptions
              ADD CONSTRAINT ck_subscriptions_duration_bounds
              CHECK (duration_months BETWEEN 4 AND 12) NOT VALID;
              ALTER TABLE subscriptions VALIDATE CONSTRAINT ck_subscriptions_duration_bounds;
            END IF;
          END$$;
        ");

        DB::statement("
          DO $$
          BEGIN
            IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'ck_subscriptions_preop_offset_bounds') THEN
              ALTER TABLE subscriptions
              ADD CONSTRAINT ck_subscriptions_preop_offset_bounds
              CHECK (preop_offset_days BETWEEN 0 AND 60) NOT VALID;
              ALTER TABLE subscriptions VALIDATE CONSTRAINT ck_subscriptions_preop_offset_bounds;
            END IF;
          END$$;
        ");

        DB::statement("
          DO $$
          BEGIN
            IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'ck_subscriptions_cadence_positive') THEN
              ALTER TABLE subscriptions
              ADD CONSTRAINT ck_subscriptions_cadence_positive
              CHECK (cadence_months >= 1) NOT VALID;
              ALTER TABLE subscriptions VALIDATE CONSTRAINT ck_subscriptions_cadence_positive;
            END IF;
          END$$;
        ");

        // --- Prevent overlapping active-like subscriptions for same (patient, product)
        DB::statement(<<<'SQL'
        DO $$
        BEGIN
          IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'ex_subscriptions_no_overlap') THEN
            ALTER TABLE subscriptions
            ADD CONSTRAINT ex_subscriptions_no_overlap
            EXCLUDE USING gist (
              patient_id WITH =,
              product_id WITH =,
              period WITH &&
            )
            WHERE (status IN ('scheduled','active','paused'));
          END IF;
        END$$;
        SQL);

        // --- Discount constraints
        DB::statement("
          DO $$
          BEGIN
            IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'ck_subscriptions_discount_exclusive') THEN
              ALTER TABLE subscriptions
              ADD CONSTRAINT ck_subscriptions_discount_exclusive
              CHECK (
                discount_type IS NULL
                OR (discount_type = 'fixed' AND discount_value_cents IS NOT NULL AND discount_value_bps IS NULL)
                OR (discount_type = 'percentage' AND discount_value_bps IS NOT NULL AND discount_value_cents IS NULL)
              ) NOT VALID;
              ALTER TABLE subscriptions VALIDATE CONSTRAINT ck_subscriptions_discount_exclusive;
            END IF;
          END$$;
        ");

        DB::statement("
          DO $$
          BEGIN
            IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'ck_subscriptions_discount_ranges') THEN
              ALTER TABLE subscriptions
              ADD CONSTRAINT ck_subscriptions_discount_ranges
              CHECK (
                (discount_value_cents IS NULL OR discount_value_cents >= 0) AND
                (discount_value_bps   IS NULL OR (discount_value_bps >= 0 AND discount_value_bps <= 10000))
              ) NOT VALID;
              ALTER TABLE subscriptions VALIDATE CONSTRAINT ck_subscriptions_discount_ranges;
            END IF;
          END$$;
        ");

        DB::statement("CREATE INDEX IF NOT EXISTS ix_subscriptions_discount_type ON subscriptions (discount_type)");

        // --- Compute dates via trigger (idempotent) ---
        DB::statement(<<<'SQL'
        CREATE OR REPLACE FUNCTION subs_compute_dates() RETURNS trigger AS $$
        BEGIN
          NEW.start_date := (NEW.surgery_date - (NEW.preop_offset_days || ' days')::interval)::date;
          NEW.end_date   := (NEW.start_date + (NEW.duration_months || ' months')::interval)::date;
          NEW.period     := daterange(NEW.start_date, NEW.end_date, '[)');
          RETURN NEW;
        END
        $$ LANGUAGE plpgsql;
        SQL);

        // Create trigger if not exists
        DB::statement(<<<'SQL'
        DO $$
        BEGIN
          IF NOT EXISTS (
            SELECT 1 FROM pg_trigger WHERE tgname = 'trg_subscriptions_compute_dates'
          ) THEN
            CREATE TRIGGER trg_subscriptions_compute_dates
            BEFORE INSERT OR UPDATE OF surgery_date, preop_offset_days, duration_months
            ON subscriptions
            FOR EACH ROW EXECUTE FUNCTION subs_compute_dates();
          END IF;
        END$$;
        SQL);
    }

    public function down(): void
    {
        DB::statement("DROP TRIGGER IF EXISTS trg_subscriptions_compute_dates ON subscriptions");
        DB::statement("DROP FUNCTION IF EXISTS subs_compute_dates");

        DB::statement("DROP INDEX IF EXISTS ix_subscriptions_discount_type");
        DB::statement("ALTER TABLE subscriptions DROP CONSTRAINT IF EXISTS ex_subscriptions_no_overlap");
        DB::statement("ALTER TABLE subscriptions DROP CONSTRAINT IF EXISTS ck_subscriptions_discount_ranges");
        DB::statement("ALTER TABLE subscriptions DROP CONSTRAINT IF EXISTS ck_subscriptions_discount_exclusive");
        DB::statement("ALTER TABLE subscriptions DROP CONSTRAINT IF EXISTS ck_subscriptions_cadence_positive");
        DB::statement("ALTER TABLE subscriptions DROP CONSTRAINT IF EXISTS ck_subscriptions_preop_offset_bounds");
        DB::statement("ALTER TABLE subscriptions DROP CONSTRAINT IF EXISTS ck_subscriptions_duration_bounds");

        Schema::dropIfExists('subscriptions');
    }
};
