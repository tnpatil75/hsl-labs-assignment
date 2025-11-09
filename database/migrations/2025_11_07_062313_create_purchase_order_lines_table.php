<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('purchase_order_lines', function (Blueprint $table) {
            $table->bigIncrements('id');

            $table->foreignId('purchase_order_id')
                ->constrained('purchase_orders')->cascadeOnUpdate()->cascadeOnDelete();

            $table->foreignId('product_id')
                ->constrained('products')->cascadeOnUpdate()->restrictOnDelete();

            $table->unsignedInteger('quantity');               // > 0
            $table->bigInteger('unit_cost_cents');             // >= 0
            $table->bigInteger('line_subtotal_cents');         // qty * unit_cost
            $table->bigInteger('line_discount_cents')->default(0);
            $table->bigInteger('line_tax_cents')->default(0);
            $table->bigInteger('line_total_cents');            // subtotal - discount + tax

            $table->jsonb('meta')->nullable();
            $table->timestampsTz();

            $table->index(['purchase_order_id'], 'ix_pol_po');
            $table->index(['purchase_order_id','product_id'], 'ix_pol_po_product');
        });

        // Checks (math & nonneg)
        DB::statement(<<<'SQL'
        DO $$
        BEGIN
          IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'ck_pol_nonneg') THEN
            ALTER TABLE purchase_order_lines
            ADD CONSTRAINT ck_pol_nonneg
            CHECK (
              quantity > 0 AND
              unit_cost_cents >= 0 AND
              line_subtotal_cents >= 0 AND
              line_discount_cents >= 0 AND
              line_tax_cents >= 0 AND
              line_total_cents >= 0
            ) NOT VALID;
            ALTER TABLE purchase_order_lines VALIDATE CONSTRAINT ck_pol_nonneg;
          END IF;

          IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'ck_pol_subtotal_math') THEN
            ALTER TABLE purchase_order_lines
            ADD CONSTRAINT ck_pol_subtotal_math
            CHECK (line_subtotal_cents = (quantity * unit_cost_cents)) NOT VALID;
            ALTER TABLE purchase_order_lines VALIDATE CONSTRAINT ck_pol_subtotal_math;
          END IF;

          IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'ck_pol_total_math') THEN
            ALTER TABLE purchase_order_lines
            ADD CONSTRAINT ck_pol_total_math
            CHECK (line_total_cents = (line_subtotal_cents - line_discount_cents + line_tax_cents)) NOT VALID;
            ALTER TABLE purchase_order_lines VALIDATE CONSTRAINT ck_pol_total_math;
          END IF;

          IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'ck_pol_discount_le_subtotal') THEN
            ALTER TABLE purchase_order_lines
            ADD CONSTRAINT ck_pol_discount_le_subtotal
            CHECK (line_discount_cents <= line_subtotal_cents) NOT VALID;
            ALTER TABLE purchase_order_lines VALIDATE CONSTRAINT ck_pol_discount_le_subtotal;
          END IF;
        END$$;
        SQL);
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE purchase_order_lines DROP CONSTRAINT IF EXISTS ck_pol_discount_le_subtotal");
        DB::statement("ALTER TABLE purchase_order_lines DROP CONSTRAINT IF EXISTS ck_pol_total_math");
        DB::statement("ALTER TABLE purchase_order_lines DROP CONSTRAINT IF EXISTS ck_pol_subtotal_math");
        DB::statement("ALTER TABLE purchase_order_lines DROP CONSTRAINT IF EXISTS ck_pol_nonneg");
        Schema::dropIfExists('purchase_order_lines');
    }
};
