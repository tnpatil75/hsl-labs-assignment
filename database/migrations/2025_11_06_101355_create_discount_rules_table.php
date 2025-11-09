<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Enums & extension (idempotent)
        DB::statement(<<<'SQL'
        DO $$
        BEGIN
          IF NOT EXISTS (SELECT 1 FROM pg_type WHERE typname = 'record_status') THEN
            CREATE TYPE record_status AS ENUM ('active','inactive');
          END IF;
          IF NOT EXISTS (SELECT 1 FROM pg_type WHERE typname = 'discount_scope') THEN
            CREATE TYPE discount_scope AS ENUM ('order','product');
          END IF;
        END$$;
        SQL);
        DB::statement("CREATE EXTENSION IF NOT EXISTS btree_gist");

        if (!Schema::hasTable('discount_rules')) {
            Schema::create('discount_rules', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->uuid('uuid')->unique('uq_discount_rules_uuid');

                $table->foreignId('provider_id')
                    ->constrained('providers')->cascadeOnUpdate()->cascadeOnDelete();

                $table->string('name', 160);
                $table->string('code', 64)->nullable();                 // provider-scoped coupon/promo
                $table->string('description', 400)->nullable();

                // start as text; cast below
                $table->string('scope', 16)->default('order');          // 'order' | 'product'
                $table->foreignId('product_id')->nullable()
                    ->constrained('products')->cascadeOnUpdate()->restrictOnDelete();

                $table->string('discount_type', 16)->nullable();        // 'fixed' | 'percentage'
                $table->bigInteger('discount_value_cents')->nullable();
                $table->integer('discount_value_bps')->nullable();      // 0..10000

                $table->bigInteger('max_discount_cents')->nullable();
                $table->bigInteger('min_order_subtotal_cents')->nullable();

                $table->timestampTz('starts_at')->nullable();
                $table->timestampTz('ends_at')->nullable();

                // mirrors; period will be raw + trigger
                $table->timestampTz('start_ts')->nullable();
                $table->timestampTz('end_ts')->nullable();

                // start as text; cast below
                $table->string('status', 16)->default('active');

                $table->boolean('auto_apply')->default(false);
                $table->boolean('is_stackable')->default(false);
                $table->unsignedInteger('per_patient_limit')->nullable();
                $table->unsignedInteger('total_usage_limit')->nullable();
                $table->unsignedInteger('current_usage_count')->default(0);

                $table->jsonb('meta')->nullable();
                $table->timestampsTz();
                $table->softDeletesTz();

                $table->unique(['provider_id','code'], 'uq_discount_rules_provider_code');
                $table->index(['provider_id','status'], 'ix_discount_rules_provider_status');
                $table->index(['provider_id','scope','product_id'], 'ix_discount_rules_scope_product');
            });
        }

        // Add tstzrange 'period' via raw SQL if missing
        if (!Schema::hasColumn('discount_rules', 'period')) {
            DB::statement("ALTER TABLE discount_rules ADD COLUMN period tstzrange");
        }

        // ---- SAFE ENUM CASTS (drop default → cast → set enum default) ----
        DB::statement("ALTER TABLE discount_rules ALTER COLUMN status DROP DEFAULT");
        DB::statement("ALTER TABLE discount_rules ALTER COLUMN status TYPE record_status USING status::record_status");
        DB::statement("ALTER TABLE discount_rules ALTER COLUMN status SET DEFAULT 'active'::record_status");

        DB::statement("ALTER TABLE discount_rules ALTER COLUMN scope DROP DEFAULT");
        DB::statement("ALTER TABLE discount_rules ALTER COLUMN scope TYPE discount_scope USING scope::discount_scope");
        DB::statement("ALTER TABLE discount_rules ALTER COLUMN scope SET DEFAULT 'order'::discount_scope");

        // ---- Integrity checks (idempotent) ----
        DB::statement("
        DO $$
        BEGIN
          IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'ck_discount_rules_discount_exclusive') THEN
            ALTER TABLE discount_rules
            ADD CONSTRAINT ck_discount_rules_discount_exclusive
            CHECK (
              discount_type IS NULL
              OR (discount_type='fixed' AND discount_value_cents IS NOT NULL AND discount_value_bps IS NULL)
              OR (discount_type='percentage' AND discount_value_bps IS NOT NULL AND discount_value_cents IS NULL)
            ) NOT VALID;
            ALTER TABLE discount_rules VALIDATE CONSTRAINT ck_discount_rules_discount_exclusive;
          END IF;
        END$$;
        ");

        DB::statement("
        DO $$
        BEGIN
          IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'ck_discount_rules_discount_ranges') THEN
            ALTER TABLE discount_rules
            ADD CONSTRAINT ck_discount_rules_discount_ranges
            CHECK (
              (discount_value_cents IS NULL OR discount_value_cents >= 0) AND
              (discount_value_bps   IS NULL OR (discount_value_bps >= 0 AND discount_value_bps <= 10000)) AND
              (max_discount_cents   IS NULL OR max_discount_cents >= 0) AND
              (min_order_subtotal_cents IS NULL OR min_order_subtotal_cents >= 0)
            ) NOT VALID;
            ALTER TABLE discount_rules VALIDATE CONSTRAINT ck_discount_rules_discount_ranges;
          END IF;
        END$$;
        ");

        DB::statement("
        DO $$
        BEGIN
          IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'ck_discount_rules_valid_schedule') THEN
            ALTER TABLE discount_rules
            ADD CONSTRAINT ck_discount_rules_valid_schedule
            CHECK (starts_at IS NULL OR ends_at IS NULL OR starts_at < ends_at) NOT VALID;
            ALTER TABLE discount_rules VALIDATE CONSTRAINT ck_discount_rules_valid_schedule;
          END IF;
        END$$;
        ");

        DB::statement("
        DO $$
        BEGIN
          IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'ck_discount_rules_scope_product') THEN
            ALTER TABLE discount_rules
            ADD CONSTRAINT ck_discount_rules_scope_product
            CHECK (
              (scope = 'product' AND product_id IS NOT NULL)
              OR (scope = 'order' AND product_id IS NULL)
            ) NOT VALID;
            ALTER TABLE discount_rules VALIDATE CONSTRAINT ck_discount_rules_scope_product;
          END IF;
        END$$;
        ");

        // ---- Compute mirrors + period via trigger (idempotent) ----
        DB::statement(<<<'SQL'
        CREATE OR REPLACE FUNCTION discount_rules_compute_period() RETURNS trigger AS $$
        BEGIN
          NEW.start_ts := NEW.starts_at;
          NEW.end_ts   := NEW.ends_at;
          NEW.period   := tstzrange(NEW.starts_at, NEW.ends_at, '[)');
          RETURN NEW;
        END
        $$ LANGUAGE plpgsql;
        SQL);

        DB::statement(<<<'SQL'
        DO $$
        BEGIN
          IF NOT EXISTS (SELECT 1 FROM pg_trigger WHERE tgname = 'trg_discount_rules_compute_period') THEN
            CREATE TRIGGER trg_discount_rules_compute_period
            BEFORE INSERT OR UPDATE OF starts_at, ends_at
            ON discount_rules
            FOR EACH ROW EXECUTE FUNCTION discount_rules_compute_period();
          END IF;
        END$$;
        SQL);

        // ---- GiST index for fast overlap queries (idempotent) ----
        DB::statement("
          CREATE INDEX IF NOT EXISTS ix_discount_rules_period_gist
          ON discount_rules
          USING gist (provider_id, period)
        ");
    }

    public function down(): void
    {
        DB::statement("DROP INDEX IF EXISTS ix_discount_rules_period_gist");
        DB::statement("DROP TRIGGER IF EXISTS trg_discount_rules_compute_period ON discount_rules");
        DB::statement("DROP FUNCTION IF EXISTS discount_rules_compute_period");

        DB::statement("ALTER TABLE discount_rules DROP CONSTRAINT IF EXISTS ck_discount_rules_scope_product");
        DB::statement("ALTER TABLE discount_rules DROP CONSTRAINT IF EXISTS ck_discount_rules_valid_schedule");
        DB::statement("ALTER TABLE discount_rules DROP CONSTRAINT IF EXISTS ck_discount_rules_discount_ranges");
        DB::statement("ALTER TABLE discount_rules DROP CONSTRAINT IF EXISTS ck_discount_rules_discount_exclusive");

        Schema::dropIfExists('discount_rules');
        // keep enums & extensions for reuse
    }
};
