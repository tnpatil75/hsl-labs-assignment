<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
        DO $$
        BEGIN
          IF NOT EXISTS (SELECT 1 FROM pg_type WHERE typname = 'user_role') THEN
            CREATE TYPE user_role AS ENUM ('patient','provider','staff','admin');
          END IF;
        END$$;
        SQL);

        Schema::create('user_roles', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->foreignId('user_id')->constrained('users')->cascadeOnUpdate()->cascadeOnDelete();
            $table->string('role', 20); // will convert to enum
            $table->timestampsTz();

            $table->unique(['user_id','role'], 'uq_user_roles_user_role');
        });

        DB::statement("
            ALTER TABLE user_roles
            ALTER COLUMN role TYPE user_role USING role::user_role
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('user_roles');
        DB::statement("DROP TYPE IF EXISTS user_role");
    }
};
