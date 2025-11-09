<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InventoryLowStock extends Model
{
    /**
     * The table associated with the model.
     */
    protected $table = 'inventory_low_stock';

    /**
     * The primary key associated with the table.
     * The view doesn't have a natural primary key,
     * but you can treat inventory_id as a unique identifier.
     */
    protected $primaryKey = 'inventory_id';

    public $incrementing = false;
    public $timestamps = false;

    /**
     * The model is read-only; disable writes.
     */
    public function save(array $options = [])
    {
        throw new \LogicException('Cannot modify a read-only view: inventory_low_stock');
    }

    public function delete()
    {
        throw new \LogicException('Cannot delete from a read-only view: inventory_low_stock');
    }

    /**
     * Optional: add convenience casts for better data typing.
     */
    protected $casts = [
        'available_qty' => 'integer',
        'effective_reorder_point' => 'integer',
        'effective_reorder_qty' => 'integer',
        'is_below_threshold' => 'boolean',
    ];

    /**
     * Optional: scope to quickly get only low-stock items.
     */
    public function scopeLow($query)
    {
        return $query->where('is_below_threshold', true);
    }
}
