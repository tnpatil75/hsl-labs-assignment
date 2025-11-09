<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('order_lines', function (Blueprint $table) {
            $table->bigIncrements('id');

            // Relationships
            $table->foreignId('order_id')
                ->constrained('orders')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();

            $table->foreignId('product_id')
                ->constrained('products')
                ->cascadeOnUpdate()
                ->restrictOnDelete();

            $table->foreignId('tax_rate_id')
                ->nullable()
                ->constrained('tax_rates')
                ->cascadeOnUpdate()
                ->nullOnDelete();

            // Financials
            $table->unsignedInteger('quantity')->default(1);
            $table->bigInteger('unit_price_cents');         // captured at order time
            $table->bigInteger('line_subtotal_cents');      // quantity * unit_price_cents
            $table->bigInteger('line_discount_cents')->default(0);
            $table->bigInteger('line_tax_cents')->default(0);
            $table->bigInteger('line_total_cents');         // subtotal - discount + tax

            // Discount metadata
            $table->string('line_discount_type', 16)->nullable(); // 'fixed' | 'percentage'
            $table->bigInteger('line_discount_value_cents')->nullable();
            $table->integer('line_discount_value_bps')->nullable(); // 0..10000

            $table->jsonb('meta')->nullable();
            $table->timestampsTz();

            // Constraints & indexes
            $table->unique(['order_id', 'product_id'], 'uq_order_lines_order_product');
            $table->index(['order_id'], 'ix_order_lines_order');
            $table->index(['tax_rate_id'], 'ix_order_lines_tax_rate');
        });

        // --- Integrity & math checks ---

        // Non-negative fields
        DB::statement("
          ALTER TABLE order_lines ADD CONSTRAINT ck_order_lines_nonneg
          CHECK (
            quantity > 0 AND
            unit_price_cents >= 0 AND
            line_subtotal_cents >= 0 AND
            line_discount_cents >= 0 AND
            line_tax_cents >= 0 AND
            line_total_cents >= 0
          ) NOT VALID
        ");
        DB::statement("ALTER TABLE order_lines VALIDATE CONSTRAINT ck_order_lines_nonneg");

        // Subtotal correctness
        DB::statement("
          ALTER TABLE order_lines ADD CONSTRAINT ck_order_lines_subtotal_math
          CHECK (line_subtotal_cents = (quantity * unit_price_cents)) NOT VALID
        ");
        DB::statement("ALTER TABLE order_lines VALIDATE CONSTRAINT ck_order_lines_subtotal_math");

        // Total correctness
        DB::statement("
          ALTER TABLE order_lines ADD CONSTRAINT ck_order_lines_total_math
          CHECK (line_total_cents = (line_subtotal_cents - line_discount_cents + line_tax_cents)) NOT VALID
        ");
        DB::statement("ALTER TABLE order_lines VALIDATE CONSTRAINT ck_order_lines_total_math");

        // Exclusive discount type
        DB::statement("
          ALTER TABLE order_lines ADD CONSTRAINT ck_order_lines_discount_exclusive
          CHECK (
            line_discount_type IS NULL
            OR (line_discount_type='fixed' AND line_discount_value_cents IS NOT NULL AND line_discount_value_bps IS NULL)
            OR (line_discount_type='percentage' AND line_discount_value_bps IS NOT NULL AND line_discount_value_cents IS NULL)
          ) NOT VALID
        ");
        DB::statement("ALTER TABLE order_lines VALIDATE CONSTRAINT ck_order_lines_discount_exclusive");

        // Discount range sanity
        DB::statement("
          ALTER TABLE order_lines ADD CONSTRAINT ck_order_lines_discount_ranges
          CHECK (
            (line_discount_value_cents IS NULL OR line_discount_value_cents >= 0)
            AND (line_discount_value_bps IS NULL OR (line_discount_value_bps >= 0 AND line_discount_value_bps <= 10000))
          ) NOT VALID
        ");
        DB::statement("ALTER TABLE order_lines VALIDATE CONSTRAINT ck_order_lines_discount_ranges");

        // Discount not exceeding subtotal
        DB::statement("
          ALTER TABLE order_lines ADD CONSTRAINT ck_order_lines_discount_le_subtotal
          CHECK (line_discount_cents <= line_subtotal_cents) NOT VALID
        ");
        DB::statement("ALTER TABLE order_lines VALIDATE CONSTRAINT ck_order_lines_discount_le_subtotal");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE order_lines DROP CONSTRAINT IF EXISTS ck_order_lines_discount_le_subtotal");
        DB::statement("ALTER TABLE order_lines DROP CONSTRAINT IF EXISTS ck_order_lines_discount_ranges");
        DB::statement("ALTER TABLE order_lines DROP CONSTRAINT IF EXISTS ck_order_lines_discount_exclusive");
        DB::statement("ALTER TABLE order_lines DROP CONSTRAINT IF EXISTS ck_order_lines_total_math");
        DB::statement("ALTER TABLE order_lines DROP CONSTRAINT IF EXISTS ck_order_lines_subtotal_math");
        DB::statement("ALTER TABLE order_lines DROP CONSTRAINT IF EXISTS ck_order_lines_nonneg");

        Schema::dropIfExists('order_lines');
    }
};
