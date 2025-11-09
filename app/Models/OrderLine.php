<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderLine extends Model
{
    protected $fillable = [
        'order_id','product_id','tax_rate_id','quantity',
        'unit_price_cents','line_subtotal_cents','line_discount_cents','line_tax_cents','line_total_cents',
        'line_discount_type','line_discount_value_cents','line_discount_value_bps','meta'
    ];

    protected $casts = ['meta'=>'array'];

    public function order() { 
        return $this->belongsTo(Order::class); 
    }
    
    public function product() { 
        return $this->belongsTo(Product::class); 
    }
    
    public function taxRate() { 
        return $this->belongsTo(TaxRate::class); 
    }
}
