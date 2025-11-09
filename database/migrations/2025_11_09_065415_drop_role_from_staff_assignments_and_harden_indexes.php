<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1) Drop unique that depends on role (if present), then drop the column
        try {
            DB::statement("ALTER TABLE staff_assignments DROP CONSTRAINT IF EXISTS uq_staff_provider_user_role");
        } catch (\Throwable $e) {}

        if (Schema::hasColumn('staff_assignments', 'role')) {
            Schema::table('staff_assignments', function (Blueprint $table) {
                $table->dropColumn('role');
            });
        }

        // 2) Drop the enum type used by role, if it exists (Postgres)
        try {
            DB::statement("DROP TYPE IF EXISTS staff_role");
        } catch (\Throwable $e) {}

        // 3) Ensure is_active has default TRUE and is NOT NULL
        DB::statement("ALTER TABLE staff_assignments ALTER COLUMN is_active SET DEFAULT TRUE;");
        DB::statement("UPDATE staff_assignments SET is_active = TRUE WHERE is_active IS NULL;");
        DB::statement("ALTER TABLE staff_assignments ALTER COLUMN is_active SET NOT NULL;");

        // 4) Helpful indexes (idempotent)
        DB::statement("CREATE INDEX IF NOT EXISTS ix_sa_provider_active ON staff_assignments (provider_id, is_active);");
        DB::statement("CREATE INDEX IF NOT EXISTS ix_sa_user_active     ON staff_assignments (user_id, is_active);");

        // 5) Prevent duplicate ACTIVE assignment for same (user, provider)
        //    Respect soft deletes if column exists (deleted_at IS NULL)
        $hasSoftDeletes = Schema::hasColumn('staff_assignments', 'deleted_at');
        $where = $hasSoftDeletes ? "WHERE is_active = TRUE AND deleted_at IS NULL" : "WHERE is_active = TRUE";

        DB::statement("
            CREATE UNIQUE INDEX IF NOT EXISTS ux_sa_user_provider_active
            ON staff_assignments (user_id, provider_id)
            $where
        ");
    }

    public function down(): void
    {
        // Drop new indexes
        DB::statement("DROP INDEX IF EXISTS ux_sa_user_provider_active;");
        DB::statement("DROP INDEX IF EXISTS ix_sa_provider_active;");
        DB::statement("DROP INDEX IF EXISTS ix_sa_user_active;");

        // Recreate enum type and role column (nullable), and old unique if you need to roll back.
        try {
            DB::statement(<<<'SQL'
            DO $$
            BEGIN
              IF NOT EXISTS (SELECT 1 FROM pg_type WHERE typname = 'staff_role') THEN
                CREATE TYPE staff_role AS ENUM ('frontdesk','nurse','doctor','manager','ops','billing','inventory');
              END IF;
            END$$;
            SQL);
        } catch (\Throwable $e) {}

        if (! Schema::hasColumn('staff_assignments', 'role')) {
            Schema::table('staff_assignments', function (Blueprint $table) {
                $table->string('role', 24)->nullable()->after('provider_id');
            });

            // convert varchar -> enum safely (allow nulls)
            try {
                DB::statement("ALTER TABLE staff_assignments ALTER COLUMN role TYPE staff_role USING role::staff_role;");
            } catch (\Throwable $e) {}
        }

        // Recreate the old unique across (provider_id, user_id, role)
        try {
            DB::statement("CREATE UNIQUE INDEX IF NOT EXISTS uq_staff_provider_user_role ON staff_assignments (provider_id, user_id, role);");
        } catch (\Throwable $e) {}

        // Allow is_active to be nullable again (optional)
        // DB::statement("ALTER TABLE staff_assignments ALTER COLUMN is_active DROP NOT NULL;");
    }
};
