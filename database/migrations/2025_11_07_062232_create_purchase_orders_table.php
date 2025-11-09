<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Enum (idempotent)
        DB::statement(<<<'SQL'
        DO $$
        BEGIN
          IF NOT EXISTS (SELECT 1 FROM pg_type WHERE typname = 'purchase_order_status') THEN
            CREATE TYPE purchase_order_status AS ENUM ('draft','confirmed','receiving','received','cancelled');
          END IF;
        END$$;
        SQL);

        Schema::create('purchase_orders', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->uuid('uuid')->unique('uq_purchase_orders_uuid');

            // Buyer = Provider (who is purchasing from HSL)
            $table->foreignId('buyer_provider_id')
                ->constrained('providers')->cascadeOnUpdate()->cascadeOnDelete();

            // Where stock will be received
            $table->foreignId('ship_to_location_id')
                ->constrained('locations')->cascadeOnUpdate()->restrictOnDelete();

            // Optional provider-scoped document number
            $table->string('po_number', 64)->nullable();

            // start as text; cast to enum below
            $table->string('status', 16)->default('draft');

            // Dates
            $table->date('expected_on')->nullable();
            $table->timestampTz('confirmed_at')->nullable();
            $table->timestampTz('received_at')->nullable();

            // Money (cents)
            $table->string('currency', 3)->default('INR');
            $table->bigInteger('subtotal_cents')->default(0);
            $table->bigInteger('discount_cents')->default(0);
            $table->bigInteger('tax_cents')->default(0);
            $table->bigInteger('shipping_cents')->default(0);
            $table->bigInteger('total_cents')->default(0);

            $table->jsonb('meta')->nullable();
            $table->timestampsTz();

            $table->unique(['buyer_provider_id','po_number'], 'uq_po_provider_number');
            $table->index(['buyer_provider_id','status'], 'ix_po_provider_status');
            $table->index(['expected_on'], 'ix_po_expected_on');
        });

        // Safe enum cast
        DB::statement("ALTER TABLE purchase_orders ALTER COLUMN status DROP DEFAULT");
        DB::statement("ALTER TABLE purchase_orders ALTER COLUMN status TYPE purchase_order_status USING status::purchase_order_status");
        DB::statement("ALTER TABLE purchase_orders ALTER COLUMN status SET DEFAULT 'draft'::purchase_order_status");

        // Money checks
        DB::statement(<<<'SQL'
        DO $$
        BEGIN
          IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'ck_po_nonneg') THEN
            ALTER TABLE purchase_orders
            ADD CONSTRAINT ck_po_nonneg
            CHECK (
              subtotal_cents >= 0 AND
              discount_cents >= 0 AND
              tax_cents >= 0 AND
              shipping_cents >= 0 AND
              total_cents >= 0
            ) NOT VALID;
            ALTER TABLE purchase_orders VALIDATE CONSTRAINT ck_po_nonneg;
          END IF;

          IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'ck_po_total_math') THEN
            ALTER TABLE purchase_orders
            ADD CONSTRAINT ck_po_total_math
            CHECK (total_cents = (subtotal_cents - discount_cents + tax_cents + shipping_cents)) NOT VALID;
            ALTER TABLE purchase_orders VALIDATE CONSTRAINT ck_po_total_math;
          END IF;
        END$$;
        SQL);
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE purchase_orders DROP CONSTRAINT IF EXISTS ck_po_total_math");
        DB::statement("ALTER TABLE purchase_orders DROP CONSTRAINT IF EXISTS ck_po_nonneg");
        Schema::dropIfExists('purchase_orders');
        // keep enum for reuse
    }
};
