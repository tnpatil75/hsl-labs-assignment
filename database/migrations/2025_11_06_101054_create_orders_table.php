<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Enums (idempotent)
        DB::statement(<<<'SQL'
        DO $$
        BEGIN
          IF NOT EXISTS (SELECT 1 FROM pg_type WHERE typname = 'order_status') THEN
            CREATE TYPE order_status AS ENUM ('draft','pending','confirmed','fulfilled','cancelled');
          END IF;
          IF NOT EXISTS (SELECT 1 FROM pg_type WHERE typname = 'payment_state') THEN
            CREATE TYPE payment_state AS ENUM ('unpaid','partial','paid','refunded');
          END IF;
        END$$;
        SQL);

        // Create table if missing (handles partial runs)
        if (!Schema::hasTable('orders')) {
            Schema::create('orders', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->uuid('uuid')->unique('uq_orders_uuid');

                $table->foreignId('provider_id')->constrained('providers')->cascadeOnUpdate()->cascadeOnDelete();
                $table->foreignId('patient_id')->constrained('patients')->cascadeOnUpdate()->cascadeOnDelete();
                $table->foreignId('subscription_id')->nullable()->constrained('subscriptions')->cascadeOnUpdate()->nullOnDelete();

                // Start as text; we cast to enums below
                $table->string('status', 16)->default('pending');        // order_status
                $table->string('payment_status', 16)->default('unpaid'); // payment_state

                $table->string('currency', 3)->default('INR');
                $table->bigInteger('subtotal_cents')->default(0);
                $table->bigInteger('discount_cents')->default(0);
                $table->bigInteger('tax_cents')->default(0);
                $table->bigInteger('shipping_cents')->default(0);
                $table->bigInteger('total_cents')->default(0);

                // Optional order-level discount
                $table->string('discount_type', 16)->nullable();         // 'fixed' | 'percentage'
                $table->bigInteger('discount_value_cents')->nullable();
                $table->integer('discount_value_bps')->nullable();       // 0..10000

                $table->jsonb('meta')->nullable();
                $table->timestampsTz();

                $table->index(['provider_id','patient_id','created_at'], 'ix_orders_provider_patient_created');
                $table->index(['subscription_id','created_at'], 'ix_orders_subscription_created');
            });
        }

        // ---- SAFE ENUM CASTS (drop default → cast → set enum default) ----
        DB::statement("ALTER TABLE orders ALTER COLUMN status DROP DEFAULT");
        DB::statement("ALTER TABLE orders ALTER COLUMN status TYPE order_status USING status::order_status");
        DB::statement("ALTER TABLE orders ALTER COLUMN status SET DEFAULT 'pending'::order_status");

        DB::statement("ALTER TABLE orders ALTER COLUMN payment_status DROP DEFAULT");
        DB::statement("ALTER TABLE orders ALTER COLUMN payment_status TYPE payment_state USING payment_status::payment_state");
        DB::statement("ALTER TABLE orders ALTER COLUMN payment_status SET DEFAULT 'unpaid'::payment_state");

        // ---- Money & discount checks (idempotent) ----
        DB::statement("
          DO $$
          BEGIN
            IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'ck_orders_money_nonneg') THEN
              ALTER TABLE orders ADD CONSTRAINT ck_orders_money_nonneg
              CHECK (subtotal_cents >= 0 AND discount_cents >= 0 AND tax_cents >= 0 AND shipping_cents >= 0 AND total_cents >= 0) NOT VALID;
              ALTER TABLE orders VALIDATE CONSTRAINT ck_orders_money_nonneg;
            END IF;
          END$$;
        ");

        DB::statement("
          DO $$
          BEGIN
            IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'ck_orders_total_math') THEN
              ALTER TABLE orders ADD CONSTRAINT ck_orders_total_math
              CHECK (total_cents = (subtotal_cents - discount_cents + tax_cents + shipping_cents)) NOT VALID;
              ALTER TABLE orders VALIDATE CONSTRAINT ck_orders_total_math;
            END IF;
          END$$;
        ");

        DB::statement("
          DO $$
          BEGIN
            IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'ck_orders_discount_exclusive') THEN
              ALTER TABLE orders ADD CONSTRAINT ck_orders_discount_exclusive
              CHECK (
                discount_type IS NULL
                OR (discount_type='fixed' AND discount_value_cents IS NOT NULL AND discount_value_bps IS NULL)
                OR (discount_type='percentage' AND discount_value_bps IS NOT NULL AND discount_value_cents IS NULL)
              ) NOT VALID;
              ALTER TABLE orders VALIDATE CONSTRAINT ck_orders_discount_exclusive;
            END IF;
          END$$;
        ");

        DB::statement("
          DO $$
          BEGIN
            IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'ck_orders_discount_ranges') THEN
              ALTER TABLE orders ADD CONSTRAINT ck_orders_discount_ranges
              CHECK (
                (discount_value_cents IS NULL OR discount_value_cents >= 0) AND
                (discount_value_bps   IS NULL OR (discount_value_bps >= 0 AND discount_value_bps <= 10000))
              ) NOT VALID;
              ALTER TABLE orders VALIDATE CONSTRAINT ck_orders_discount_ranges;
            END IF;
          END$$;
        ");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE orders DROP CONSTRAINT IF EXISTS ck_orders_discount_ranges");
        DB::statement("ALTER TABLE orders DROP CONSTRAINT IF EXISTS ck_orders_discount_exclusive");
        DB::statement("ALTER TABLE orders DROP CONSTRAINT IF EXISTS ck_orders_total_math");
        DB::statement("ALTER TABLE orders DROP CONSTRAINT IF EXISTS ck_orders_money_nonneg");
        Schema::dropIfExists('orders');
        // Keep enums for reuse
    }
};
