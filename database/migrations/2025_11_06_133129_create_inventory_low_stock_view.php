<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
        CREATE OR REPLACE VIEW inventory_low_stock AS
        SELECT
            i.id AS inventory_id,
            i.location_id,
            i.product_id,
            i.provider_id,
            p.name AS product_name,
            p.sku AS product_sku,
            (i.on_hand - i.reserved) AS available_qty,
            COALESCE(NULLIF(i.reorder_point, 0), p.default_reorder_point) AS effective_reorder_point,
            COALESCE(NULLIF(i.reorder_qty, 0), p.default_reorder_qty) AS effective_reorder_qty,
            (i.on_hand - i.reserved) <= COALESCE(
                NULLIF(i.reorder_point, 0),
                p.default_reorder_point
            ) AS is_below_threshold
        FROM inventories i
        JOIN products p ON p.id = i.product_id
        WHERE p.low_stock_alert_enabled = TRUE;
        SQL);
    }

    public function down(): void
    {
        DB::statement("DROP VIEW IF EXISTS inventory_low_stock");
    }
};
