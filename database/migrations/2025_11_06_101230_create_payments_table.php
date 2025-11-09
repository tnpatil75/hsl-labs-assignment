<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Enums (idempotent)
        DB::statement(<<<'SQL'
        DO $$
        BEGIN
          IF NOT EXISTS (SELECT 1 FROM pg_type WHERE typname = 'payment_status') THEN
            CREATE TYPE payment_status AS ENUM ('pending','succeeded','failed','refunded','cancelled');
          END IF;
          IF NOT EXISTS (SELECT 1 FROM pg_type WHERE typname = 'payment_method') THEN
            CREATE TYPE payment_method AS ENUM ('card','upi','netbanking','cash','other');
          END IF;
        END$$;
        SQL);

        // Create table if missing (handles partial/failed runs)
        if (!Schema::hasTable('payments')) {
            Schema::create('payments', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->uuid('uuid')->unique('uq_payments_uuid');

                $table->foreignId('invoice_id')->constrained('invoices')->cascadeOnUpdate()->cascadeOnDelete();
                $table->foreignId('order_id')->nullable()->constrained('orders')->cascadeOnUpdate()->nullOnDelete();

                $table->foreignId('provider_id')->constrained('providers')->cascadeOnUpdate()->cascadeOnDelete();
                $table->foreignId('patient_id')->constrained('patients')->cascadeOnUpdate()->cascadeOnDelete();

                // start as text; cast to enums below
                $table->string('status', 16)->default('pending'); // payment_status
                $table->string('method', 16)->default('card');    // payment_method

                $table->string('currency', 3)->default('INR');
                $table->bigInteger('amount_cents');               // > 0
                $table->string('processor_txn_id', 120)->nullable();
                $table->timestampTz('processed_at')->nullable();

                $table->jsonb('meta')->nullable();
                $table->timestampsTz();

                $table->index(['invoice_id','status'], 'ix_payments_invoice_status');
            });
        }

        // ---- SAFE ENUM CASTS (drop default → cast → set enum default) ----
        DB::statement("ALTER TABLE payments ALTER COLUMN status DROP DEFAULT");
        DB::statement("ALTER TABLE payments ALTER COLUMN status TYPE payment_status USING status::payment_status");
        DB::statement("ALTER TABLE payments ALTER COLUMN status SET DEFAULT 'pending'::payment_status");

        DB::statement("ALTER TABLE payments ALTER COLUMN method DROP DEFAULT");
        DB::statement("ALTER TABLE payments ALTER COLUMN method TYPE payment_method USING method::payment_method");
        DB::statement("ALTER TABLE payments ALTER COLUMN method SET DEFAULT 'card'::payment_method");

        // ---- Checks (idempotent) ----
        DB::statement("
          DO $$
          BEGIN
            IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'ck_payments_amount_positive') THEN
              ALTER TABLE payments ADD CONSTRAINT ck_payments_amount_positive
              CHECK (amount_cents > 0) NOT VALID;
              ALTER TABLE payments VALIDATE CONSTRAINT ck_payments_amount_positive;
            END IF;
          END$$;
        ");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE payments DROP CONSTRAINT IF EXISTS ck_payments_amount_positive");
        Schema::dropIfExists('payments');
        // keep enums for reuse
    }
};
