<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // simple string role; default 'provider' for demo; index for quick checks
            $table->string('role', 30)->default('provider')->after('password')->index();
        });

        // Optional (Postgres) check constraint for allowed roles
        // Comment this out if you're not on Postgres.
        DB::statement("
            ALTER TABLE users
            ADD CONSTRAINT users_role_check
            CHECK (role IN ('provider','staff','patient','admin'))
        ");
    }

    public function down(): void
    {
        // Drop check constraint (Postgres). Ignore errors if not present.
        try { DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_role_check'); } catch (\Throwable $e) {}

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['role']);
            $table->dropColumn('role');
        });
    }
};
