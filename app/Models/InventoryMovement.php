<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Contracts\HasUuid;

class InventoryMovement extends Model
{
    use HasUuid;

    protected $fillable = [
        'uuid',
        'inventory_id',
        'product_id',
        'location_id',
        'quantity_delta',
        'reason',
        'actor_user_id',
        'reference',
        'occurred_at',
        'source_type',
        'source_id',
    ];

    protected $casts = [
        'occurred_at' => 'datetime',
        'reference'   => 'array',
    ];

    public function inventory() { 
        return $this->belongsTo(Inventory::class); 
    }
    
    public function location() { 
        return $this->belongsTo(Location::class); 
    }
    
    public function product() { 
        return $this->belongsTo(Product::class); 
    }
    
    public function actor() { 
        return $this->belongsTo(User::class, 'actor_user_id'); 
    }
}
