<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
        DO $$
        BEGIN
            IF NOT EXISTS (
                SELECT 1
                FROM pg_type t
                JOIN pg_enum e ON t.oid = e.enumtypid
                WHERE t.typname = 'movement_reason' AND e.enumlabel = 'renewal'
            ) THEN
                ALTER TYPE movement_reason ADD VALUE 'renewal';
            END IF;
        END$$;
        SQL);
    }

    public function down(): void
    {
        // Removing enum values in PG is non-trivial; keep as no-op.
    }
};
