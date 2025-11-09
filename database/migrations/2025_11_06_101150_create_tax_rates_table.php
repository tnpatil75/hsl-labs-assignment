<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Enums + extensions (idempotent)
        DB::statement(<<<'SQL'
        DO $$
        BEGIN
          IF NOT EXISTS (SELECT 1 FROM pg_type WHERE typname = 'record_status') THEN
            CREATE TYPE record_status AS ENUM ('active','inactive');
          END IF;
        END$$;
        SQL);
        DB::statement("CREATE EXTENSION IF NOT EXISTS btree_gist");

        // Create table if not present (handles partial/failed runs)
        if (!Schema::hasTable('tax_rates')) {
            Schema::create('tax_rates', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->uuid('uuid')->unique('uq_tax_rates_uuid');

                $table->foreignId('provider_id')
                    ->constrained('providers')->cascadeOnUpdate()->cascadeOnDelete();

                $table->string('tax_code', 32);              // e.g. GST/CGST/SGST/VAT/ZERO
                $table->string('name', 160)->nullable();

                $table->unsignedSmallInteger('rate_bps');    // 0..10000 (0..100.00%)
                $table->boolean('is_inclusive')->default(false);

                $table->date('valid_from')->nullable();
                $table->date('valid_to')->nullable();

                // Mirrors + range (filled by trigger)
                $table->date('start_date')->nullable();
                $table->date('end_date')->nullable();
                // 'period' daterange added below via raw SQL

                // start as text; cast to enum below
                $table->string('status', 16)->default('active');

                $table->string('country', 2)->default('IN');
                $table->string('state_code', 8)->nullable();

                $table->jsonb('meta')->nullable();
                $table->timestampsTz();

                $table->index(['provider_id','tax_code','status'], 'ix_tax_rates_provider_code_status');
            });
        }

        // Add 'period' as daterange if missing (Laravel has no $table->daterange())
        if (!Schema::hasColumn('tax_rates', 'period')) {
            DB::statement("ALTER TABLE tax_rates ADD COLUMN period daterange");
        }

        // ---- SAFE ENUM CAST (drop default → cast → set enum default) ----
        DB::statement("ALTER TABLE tax_rates ALTER COLUMN status DROP DEFAULT");
        DB::statement("ALTER TABLE tax_rates ALTER COLUMN status TYPE record_status USING status::record_status");
        DB::statement("ALTER TABLE tax_rates ALTER COLUMN status SET DEFAULT 'active'::record_status");

        // ---- Integrity checks (idempotent) ----
        DB::statement("
          DO $$
          BEGIN
            IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'ck_tax_rates_rate_range') THEN
              ALTER TABLE tax_rates
              ADD CONSTRAINT ck_tax_rates_rate_range
              CHECK (rate_bps >= 0 AND rate_bps <= 10000) NOT VALID;
              ALTER TABLE tax_rates VALIDATE CONSTRAINT ck_tax_rates_rate_range;
            END IF;
          END$$;
        ");

        DB::statement("
          DO $$
          BEGIN
            IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'ck_tax_rates_valid_range') THEN
              ALTER TABLE tax_rates
              ADD CONSTRAINT ck_tax_rates_valid_range
              CHECK (valid_from IS NULL OR valid_to IS NULL OR valid_from < valid_to) NOT VALID;
              ALTER TABLE tax_rates VALIDATE CONSTRAINT ck_tax_rates_valid_range;
            END IF;
          END$$;
        ");

        // ---- Compute start/end/period via trigger (idempotent) ----
        DB::statement(<<<'SQL'
        CREATE OR REPLACE FUNCTION tax_rates_compute_period() RETURNS trigger AS $$
        BEGIN
          NEW.start_date := NEW.valid_from;
          NEW.end_date   := NEW.valid_to;
          NEW.period     := daterange(NEW.valid_from, NEW.valid_to, '[)');
          RETURN NEW;
        END
        $$ LANGUAGE plpgsql;
        SQL);

        DB::statement(<<<'SQL'
        DO $$
        BEGIN
          IF NOT EXISTS (
            SELECT 1 FROM pg_trigger WHERE tgname = 'trg_tax_rates_compute_period'
          ) THEN
            CREATE TRIGGER trg_tax_rates_compute_period
            BEFORE INSERT OR UPDATE OF valid_from, valid_to
            ON tax_rates
            FOR EACH ROW EXECUTE FUNCTION tax_rates_compute_period();
          END IF;
        END$$;
        SQL);

        // ---- Prevent overlapping active periods per (provider, tax_code) ----
        DB::statement(<<<'SQL'
        DO $$
        BEGIN
          IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'ex_tax_rates_no_overlap') THEN
            ALTER TABLE tax_rates
            ADD CONSTRAINT ex_tax_rates_no_overlap
            EXCLUDE USING gist (
              provider_id WITH =,
              tax_code WITH =,
              period WITH &&
            )
            WHERE (status = 'active');
          END IF;
        END$$;
        SQL);
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE tax_rates DROP CONSTRAINT IF EXISTS ex_tax_rates_no_overlap");
        DB::statement("ALTER TABLE tax_rates DROP CONSTRAINT IF EXISTS ck_tax_rates_valid_range");
        DB::statement("ALTER TABLE tax_rates DROP CONSTRAINT IF EXISTS ck_tax_rates_rate_range");

        DB::statement("DROP TRIGGER IF EXISTS trg_tax_rates_compute_period ON tax_rates");
        DB::statement("DROP FUNCTION IF EXISTS tax_rates_compute_period");

        Schema::dropIfExists('tax_rates');
        // keep record_status enum & btree_gist extension for reuse
    }
};
