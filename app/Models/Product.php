<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Contracts\HasUuid;

class Product extends Model
{
    use HasUuid;

    protected $fillable = [
        'uuid','name','sku','description','image_url','unit_label','is_taxable','is_active',
        'default_reorder_point','default_reorder_qty','attributes','meta'
    ];

    protected $casts = [
        'is_taxable' => 'bool',
        'is_active'  => 'bool',
        'attributes' => 'array',
        'meta'       => 'array',
    ];

    public function inventories() { 
        return $this->hasMany(Inventory::class); 
    }

    public function orderLines() { 
        return $this->hasMany(OrderLine::class); 
    }
    
    public function subscriptions() { 
        return $this->hasMany(Subscription::class); 
    }
}
