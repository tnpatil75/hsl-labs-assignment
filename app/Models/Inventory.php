<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Contracts\HasUuid;
use App\Enums\RecordStatus;

class Inventory extends Model
{
    use HasUuid;

    protected $fillable = [
        'uuid','location_id','product_id','provider_id',
        'on_hand','reserved','reorder_point','reorder_qty','status','meta'
    ];

    protected $casts = [
        'status' => RecordStatus::class,
        'meta'   => 'array',
    ];

    public function location() { 
        return $this->belongsTo(Location::class); 
    }
    
    public function product() { 
        return $this->belongsTo(Product::class); 
    }
    
    public function provider() { 
        return $this->belongsTo(Provider::class); 
    }

    public function movements() { 
        return $this->hasMany(InventoryMovement::class); 
    }
}
