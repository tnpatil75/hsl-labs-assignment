<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Needed for CREATE INDEX CONCURRENTLY
    public $withinTransaction = false;

    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->bigIncrements('id');

            // Identity & ownership
            $table->uuid('uuid')->unique('uq_products_uuid');
            $table->foreignId('provider_id')->nullable()
                ->constrained('providers')->cascadeOnUpdate()->nullOnDelete();

            // Core catalog fields
            $table->string('name', 200);
            $table->string('sku', 128)->nullable();       // scoped unique via partial index (below)
            $table->text('description')->nullable();
            $table->string('image_url', 512)->nullable(); // URL or relative path
            $table->string('unit_label', 120)->nullable(); // e.g., "bottle (60 capsules)"
            // Defaults used when a location hasn't set its own reorder settings
            $table->unsignedInteger('default_reorder_point')->default(0);
            $table->unsignedInteger('default_reorder_qty')->default(0);
            $table->boolean('low_stock_alert_enabled')->default(true);


            $table->boolean('is_taxable')->default(false);
            $table->boolean('is_active')->default(true);

            // Free-form attributes (Postgres JSONB)
            $table->jsonb('attributes')->nullable();

            $table->timestampsTz();
            $table->softDeletesTz();

            // Helpful non-unique indexes
            $table->index(['provider_id', 'is_active'], 'ix_products_provider_active');
        });

        // ---- Integrity checks (Postgres) ----
        // name must not be blank; sku if present must not be blank
        DB::statement("
            ALTER TABLE products
            ADD CONSTRAINT ck_products_name_not_blank
            CHECK (length(btrim(name)) > 0) NOT VALID
        ");
        DB::statement("ALTER TABLE products VALIDATE CONSTRAINT ck_products_name_not_blank");

        DB::statement("
            ALTER TABLE products
            ADD CONSTRAINT ck_products_sku_not_blank
            CHECK (sku IS NULL OR length(btrim(sku)) > 0) NOT VALID
        ");
        DB::statement("ALTER TABLE products VALIDATE CONSTRAINT ck_products_sku_not_blank");

        // ---- Extensions & advanced indexes ----
        DB::statement("CREATE EXTENSION IF NOT EXISTS pg_trgm");

        // 1) Partial UNIQUE: provider+sku must be unique among active (non-deleted) rows
        DB::statement("
            CREATE UNIQUE INDEX CONCURRENTLY IF NOT EXISTS uq_products_provider_sku_active
            ON products (provider_id, sku)
            WHERE deleted_at IS NULL AND sku IS NOT NULL
        ");

        // 2) GIN on JSONB attributes for key/value existence queries
        DB::statement("
            CREATE INDEX CONCURRENTLY IF NOT EXISTS ix_products_attributes_gin
            ON products USING gin (attributes)
        ");

        // 3) Trigram on name for fuzzy search
        DB::statement("
            CREATE INDEX CONCURRENTLY IF NOT EXISTS ix_products_name_trgm
            ON products USING gin (name gin_trgm_ops)
        ");

        DB::statement("
        ALTER TABLE products
        ADD CONSTRAINT ck_products_default_thresholds_nonneg
        CHECK (default_reorder_point >= 0 AND default_reorder_qty >= 0) NOT VALID
        ");

        DB::statement("ALTER TABLE products VALIDATE CONSTRAINT ck_products_default_thresholds_nonneg");

    }

    public function down(): void
    {
        // Drop concurrent-created indexes first (DROP CONCURRENTLY is not supported in transactions, but down() doesn't run in a txn)
        DB::statement("DROP INDEX IF EXISTS ix_products_name_trgm");
        DB::statement("DROP INDEX IF EXISTS ix_products_attributes_gin");
        DB::statement("DROP INDEX IF EXISTS uq_products_provider_sku_active");

        // Drop checks
        DB::statement("ALTER TABLE products DROP CONSTRAINT IF EXISTS ck_products_sku_not_blank");
        DB::statement("ALTER TABLE products DROP CONSTRAINT IF EXISTS ck_products_name_not_blank");
        DB::statement("ALTER TABLE products DROP CONSTRAINT IF EXISTS ck_products_default_thresholds_nonneg");

        Schema::dropIfExists('products');
    }
};
