<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Enum (idempotent)
        DB::statement(<<<'SQL'
        DO $$
        BEGIN
          IF NOT EXISTS (SELECT 1 FROM pg_type WHERE typname = 'invoice_status') THEN
            CREATE TYPE invoice_status AS ENUM ('draft','issued','paid','void','cancelled','overdue');
          END IF;
        END$$;
        SQL);

        // Create table if missing (handles partial runs)
        if (!Schema::hasTable('invoices')) {
            Schema::create('invoices', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->uuid('uuid')->unique('uq_invoices_uuid');

                $table->foreignId('order_id')->constrained('orders')->cascadeOnUpdate()->cascadeOnDelete();
                $table->foreignId('subscription_id')->nullable()->constrained('subscriptions')->cascadeOnUpdate()->nullOnDelete();
                $table->foreignId('provider_id')->constrained('providers')->cascadeOnUpdate()->cascadeOnDelete();
                $table->foreignId('patient_id')->constrained('patients')->cascadeOnUpdate()->cascadeOnDelete();

                // start as text; cast to enum below
                $table->string('status', 16)->default('draft');

                $table->string('invoice_no', 64)->nullable(); // provider-scoped
                $table->date('issued_at')->nullable();
                $table->date('due_at')->nullable();

                $table->string('currency', 3)->default('INR');
                $table->bigInteger('amount_due_cents')->default(0);
                $table->bigInteger('amount_paid_cents')->default(0);
                $table->bigInteger('balance_cents')->default(0); // maintained via trigger

                $table->jsonb('meta')->nullable();
                $table->timestampsTz();

                $table->unique(['provider_id','invoice_no'], 'uq_invoices_provider_number');
                $table->index(['status','due_at'], 'ix_invoices_status_due');
            });
        }

        // SAFE ENUM CAST: drop default → cast → set enum default
        DB::statement("ALTER TABLE invoices ALTER COLUMN status DROP DEFAULT");
        DB::statement("ALTER TABLE invoices ALTER COLUMN status TYPE invoice_status USING status::invoice_status");
        DB::statement("ALTER TABLE invoices ALTER COLUMN status SET DEFAULT 'draft'::invoice_status");

        // Money sanity (idempotent)
        DB::statement(<<<'SQL'
        DO $$
        BEGIN
          IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'ck_invoices_money_nonneg') THEN
            ALTER TABLE invoices
            ADD CONSTRAINT ck_invoices_money_nonneg
            CHECK (amount_due_cents >= 0 AND amount_paid_cents >= 0 AND balance_cents >= 0) NOT VALID;
            ALTER TABLE invoices VALIDATE CONSTRAINT ck_invoices_money_nonneg;
          END IF;
        END$$;
        SQL);

        // Maintain balance_cents via trigger (idempotent)
        DB::statement(<<<'SQL'
        CREATE OR REPLACE FUNCTION invoices_compute_balance() RETURNS trigger AS $$
        BEGIN
          NEW.balance_cents := NEW.amount_due_cents - NEW.amount_paid_cents;
          RETURN NEW;
        END
        $$ LANGUAGE plpgsql;
        SQL);

        DB::statement(<<<'SQL'
        DO $$
        BEGIN
          IF NOT EXISTS (
            SELECT 1 FROM pg_trigger WHERE tgname = 'trg_invoices_compute_balance'
          ) THEN
            CREATE TRIGGER trg_invoices_compute_balance
            BEFORE INSERT OR UPDATE OF amount_due_cents, amount_paid_cents
            ON invoices
            FOR EACH ROW EXECUTE FUNCTION invoices_compute_balance();
          END IF;
        END$$;
        SQL);
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE invoices DROP CONSTRAINT IF EXISTS ck_invoices_money_nonneg");
        DB::statement("DROP TRIGGER IF EXISTS trg_invoices_compute_balance ON invoices");
        DB::statement("DROP FUNCTION IF EXISTS invoices_compute_balance");
        Schema::dropIfExists('invoices');
        // keep invoice_status enum for reuse
    }
};
