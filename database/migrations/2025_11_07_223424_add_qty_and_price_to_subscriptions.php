<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
            Schema::table('subscriptions', function (Blueprint $table) {
                // qty + unit price (use sensible defaults for existing rows)
                $table->integer('qty')->default(1)->after('duration_months');
                $table->integer('unit_price_cents')->default(0)->after('qty');

                // if your code uses next_renewal_date, add it if missing
                if (! Schema::hasColumn('subscriptions', 'next_renewal_date')) {
                    $table->date('next_renewal_date')->nullable()->after('unit_price_cents');
                }
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            if (Schema::hasColumn('subscriptions', 'next_renewal_date')) {
                $table->dropColumn('next_renewal_date');
            }
            $table->dropColumn(['qty', 'unit_price_cents']);
        });
    }
};
