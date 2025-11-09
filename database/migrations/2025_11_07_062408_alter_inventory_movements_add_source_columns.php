<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('inventory_movements', function (Blueprint $table) {
            if (!Schema::hasColumn('inventory_movements', 'source_type')) {
                $table->string('source_type', 32)->nullable()->after('reason'); // 'PurchaseOrder' | 'Order' | ...
            }
            if (!Schema::hasColumn('inventory_movements', 'source_id')) {
                $table->unsignedBigInteger('source_id')->nullable()->after('source_type');
            }
        });

        // Pair integrity & index
        DB::statement(<<<'SQL'
        DO $$
        BEGIN
          IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'ck_inv_mov_source_pair') THEN
            ALTER TABLE inventory_movements
            ADD CONSTRAINT ck_inv_mov_source_pair
            CHECK (
              (source_type IS NULL AND source_id IS NULL) OR
              (source_type IS NOT NULL AND source_id IS NOT NULL)
            ) NOT VALID;
            ALTER TABLE inventory_movements VALIDATE CONSTRAINT ck_inv_mov_source_pair;
          END IF;
        END$$;
        SQL);

        DB::statement("CREATE INDEX IF NOT EXISTS ix_inv_mov_source ON inventory_movements (source_type, source_id)");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE inventory_movements DROP CONSTRAINT IF EXISTS ck_inv_mov_source_pair");
        DB::statement("DROP INDEX IF EXISTS ix_inv_mov_source");

        Schema::table('inventory_movements', function (Blueprint $table) {
            if (Schema::hasColumn('inventory_movements', 'source_id')) {
                $table->dropColumn('source_id');
            }
            if (Schema::hasColumn('inventory_movements', 'source_type')) {
                $table->dropColumn('source_type');
            }
        });
    }
};
