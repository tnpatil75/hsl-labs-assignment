<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PurchaseOrderLine extends Model
{
    protected $fillable = [
        'purchase_order_id','product_id','quantity','unit_cost_cents',
        'line_subtotal_cents','line_discount_cents','line_tax_cents','line_total_cents','meta'
    ];

    protected $casts = [
        'quantity' => 'integer',
        'meta'     => 'array',
    ];

    public function purchaseOrder() { 
        return $this->belongsTo(PurchaseOrder::class); 
    }
    
    public function product() { 
        return $this->belongsTo(Product::class); 
    }
}
