<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Movement reasons
        DB::statement(<<<'SQL'
        DO $$
        BEGIN
          IF NOT EXISTS (SELECT 1 FROM pg_type WHERE typname = 'movement_reason') THEN
            CREATE TYPE movement_reason AS ENUM (
              'purchase_receipt',   -- received from supplier/HSL
              'sale_issue',         -- issued to patient/order
              'return_in',          -- patient return in
              'return_out',         -- return to supplier
              'transfer_in',        -- moved in from another location
              'transfer_out',       -- moved out to another location
              'adjustment',         -- manual cycle count/adjust
              'correction'          -- data fix
            );
          END IF;
        END$$;
        SQL);

        Schema::create('inventory_movements', function (Blueprint $table) {
            $table->bigIncrements('id');

            $table->foreignId('inventory_id')
                ->constrained('inventories')->cascadeOnUpdate()->cascadeOnDelete();

            $table->foreignId('product_id')
                ->constrained('products')->cascadeOnUpdate()->cascadeOnDelete();

            $table->foreignId('location_id')
                ->constrained('locations')->cascadeOnUpdate()->cascadeOnDelete();

            $table->integer('quantity_delta'); // +ve for in, -ve for out
            $table->string('reason', 30);      // cast to enum below

            // Optional actor + reference for traceability
            $table->foreignId('actor_user_id')->nullable()
                ->constrained('users')->cascadeOnUpdate()->nullOnDelete();

            // Link back to any domain record (order id, shipment id, etc.)
            $table->jsonb('reference')->nullable();

            $table->timestampTz('occurred_at')->useCurrent();
            $table->timestampsTz();

            // Useful indexes
            $table->index(['inventory_id','occurred_at'], 'ix_inv_mov_inv_occurred');
            $table->index(['product_id','occurred_at'], 'ix_inv_mov_product_occurred');
        });

        // Cast to enum + checks
        DB::statement("ALTER TABLE inventory_movements ALTER COLUMN reason TYPE movement_reason USING reason::movement_reason");

        DB::statement("
          ALTER TABLE inventory_movements
          ADD CONSTRAINT ck_inv_mov_qty_nonzero
          CHECK (quantity_delta <> 0) NOT VALID
        ");
        DB::statement("ALTER TABLE inventory_movements VALIDATE CONSTRAINT ck_inv_mov_qty_nonzero");
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_movements');
        DB::statement("DROP TYPE IF EXISTS movement_reason");
    }
};
