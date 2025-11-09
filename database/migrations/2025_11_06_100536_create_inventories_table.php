<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Ensure enum exists
        DB::statement(<<<'SQL'
        DO $$
        BEGIN
          IF NOT EXISTS (SELECT 1 FROM pg_type WHERE typname = 'record_status') THEN
            CREATE TYPE record_status AS ENUM ('active','inactive');
          END IF;
        END$$;
        SQL);

        // Create table if it doesn't exist (handles partial runs)
        if (!Schema::hasTable('inventories')) {
            Schema::create('inventories', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->uuid('uuid')->unique('uq_inventories_uuid');

                $table->foreignId('location_id')
                    ->constrained('locations')->cascadeOnUpdate()->cascadeOnDelete();

                $table->foreignId('product_id')
                    ->constrained('products')->cascadeOnUpdate()->cascadeOnDelete();

                // Optional denormalized provider for faster joins
                $table->foreignId('provider_id')->nullable()
                    ->constrained('providers')->cascadeOnUpdate()->nullOnDelete();

                $table->unsignedInteger('on_hand')->default(0);
                $table->unsignedInteger('reserved')->default(0);
                $table->unsignedInteger('reorder_point')->default(0);
                $table->unsignedInteger('reorder_qty')->default(0);

                // start as text, cast to enum below
                $table->string('status', 20)->default('active');
                $table->jsonb('meta')->nullable();

                $table->timestampsTz();

                $table->unique(['location_id','product_id'], 'uq_inventories_location_product');
                $table->index(['product_id'], 'ix_inventories_product');
                $table->index(['provider_id','location_id'], 'ix_inventories_provider_location');
            });
        }

        // ---- Checks (create if missing) ----
        DB::statement("
          DO $$
          BEGIN
            IF NOT EXISTS (
              SELECT 1 FROM pg_constraint WHERE conname = 'ck_inventories_nonnegative'
            ) THEN
              ALTER TABLE inventories
              ADD CONSTRAINT ck_inventories_nonnegative
              CHECK (
                on_hand >= 0 AND reserved >= 0 AND reorder_point >= 0 AND reorder_qty >= 0
              ) NOT VALID;
              ALTER TABLE inventories VALIDATE CONSTRAINT ck_inventories_nonnegative;
            END IF;
          END$$;
        ");

        DB::statement("
          DO $$
          BEGIN
            IF NOT EXISTS (
              SELECT 1 FROM pg_constraint WHERE conname = 'ck_inventories_reserved_le_onhand'
            ) THEN
              ALTER TABLE inventories
              ADD CONSTRAINT ck_inventories_reserved_le_onhand
              CHECK (reserved <= on_hand) NOT VALID;
              ALTER TABLE inventories VALIDATE CONSTRAINT ck_inventories_reserved_le_onhand;
            END IF;
          END$$;
        ");

        // ---- Cast status to ENUM safely (drop default → cast → set enum default) ----
        DB::statement("ALTER TABLE inventories ALTER COLUMN status DROP DEFAULT");
        DB::statement("ALTER TABLE inventories ALTER COLUMN status TYPE record_status USING status::record_status");
        DB::statement("ALTER TABLE inventories ALTER COLUMN status SET DEFAULT 'active'::record_status");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE inventories DROP CONSTRAINT IF EXISTS ck_inventories_reserved_le_onhand");
        DB::statement("ALTER TABLE inventories DROP CONSTRAINT IF EXISTS ck_inventories_nonnegative");
        Schema::dropIfExists('inventories');
        // keep record_status enum for reuse
    }
};
