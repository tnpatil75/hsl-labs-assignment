<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // We’ll create partial indexes concurrently – keep migration out of a DB txn.
    public $withinTransaction = false;

    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->uuid('uuid')->unique('uq_users_uuid');
            $table->string('name', 160);
            $table->string('email', 190)->nullable(); // unique enforced via partial index
            $table->string('phone', 32)->nullable();  // unique enforced via partial index
            $table->string('password')->nullable();   // patients might be created before onboarding
            $table->boolean('is_active')->default(true);
            $table->jsonb('meta')->nullable();

            $table->timestampTz('email_verified_at')->nullable();
            $table->rememberToken();

            $table->timestampsTz();
            $table->softDeletesTz();

            // CHECK: at least one of email or phone must be present
            // (use NOT VALID + VALIDATE for online safety)
        });

        DB::statement("
            ALTER TABLE users
            ADD CONSTRAINT ck_users_email_or_phone
            CHECK (email IS NOT NULL OR phone IS NOT NULL) NOT VALID
        ");
        DB::statement("ALTER TABLE users VALIDATE CONSTRAINT ck_users_email_or_phone");

        // Extensions we’ll use
        DB::statement("CREATE EXTENSION IF NOT EXISTS pg_trgm");

        // Partial UNIQUE indexes (concurrent) – only when NOT NULL
        DB::statement("
            CREATE UNIQUE INDEX CONCURRENTLY IF NOT EXISTS uq_users_email_nn
            ON users (lower(email))
            WHERE email IS NOT NULL
        ");
        DB::statement("
            CREATE UNIQUE INDEX CONCURRENTLY IF NOT EXISTS uq_users_phone_nn
            ON users (phone)
            WHERE phone IS NOT NULL
        ");

        // Trigram for fuzzy search on name
        DB::statement("
            CREATE INDEX CONCURRENTLY IF NOT EXISTS ix_users_name_trgm
            ON users USING gin (name gin_trgm_ops)
        ");
    }

    public function down(): void
    {
        // Drop indexes first (concurrent not allowed in DROP)
        DB::statement("DROP INDEX IF EXISTS ix_users_name_trgm");
        DB::statement("DROP INDEX IF EXISTS uq_users_phone_nn");
        DB::statement("DROP INDEX IF EXISTS uq_users_email_nn");

        Schema::dropIfExists('users');
    }
};
