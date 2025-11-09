<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            if (!Schema::hasColumn('invoices', 'billing_period_start')) {
                $table->date('billing_period_start')->nullable()->after('currency');
            }
            if (!Schema::hasColumn('invoices', 'billing_period_end')) {
                $table->date('billing_period_end')->nullable()->after('billing_period_start');
            }
        });

        // Allow invoices without an Order (renewals that don’t materialize an order)
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropForeign(['order_id']);
        });
        Schema::table('invoices', function (Blueprint $table) {
            $table->foreignId('order_id')->nullable()->change();
            $table->foreign('order_id')->references('id')->on('orders')
                  ->cascadeOnUpdate()->nullOnDelete();
        });

        // Idempotency guard
        DB::statement("
          DO $$
          BEGIN
            IF NOT EXISTS (
              SELECT 1
              FROM pg_constraint
              WHERE conname = 'uq_invoices_sub_billing_start'
            ) THEN
              ALTER TABLE invoices
              ADD CONSTRAINT uq_invoices_sub_billing_start
              UNIQUE (subscription_id, billing_period_start);
            END IF;
          END$$;
        ");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE invoices DROP CONSTRAINT IF EXISTS uq_invoices_sub_billing_start");

        Schema::table('invoices', function (Blueprint $table) {
            if (Schema::hasColumn('invoices', 'billing_period_end')) {
                $table->dropColumn('billing_period_end');
            }
            if (Schema::hasColumn('invoices', 'billing_period_start')) {
                $table->dropColumn('billing_period_start');
            }
        });
    }
};
