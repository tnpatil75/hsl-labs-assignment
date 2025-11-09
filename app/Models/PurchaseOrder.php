<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Contracts\HasUuid;

class PurchaseOrder extends Model
{
    use HasUuid;

    protected $fillable = [
        'uuid','buyer_provider_id','ship_to_location_id','po_number','status',
        'expected_on','confirmed_at','received_at',
        'currency','subtotal_cents','discount_cents','tax_cents','shipping_cents','total_cents','meta'
    ];

    protected $casts = [
        'expected_on'  => 'date',
        'confirmed_at' => 'datetime',
        'received_at'  => 'datetime',
        'meta'         => 'array',
    ];

    // Relationships
    public function buyerProvider() { 
        return $this->belongsTo(Provider::class, 'buyer_provider_id'); 
    }
    
    public function shipToLocation() { 
        return $this->belongsTo(Location::class, 'ship_to_location_id'); 
    }
    
    public function lines()         { 
        return $this->hasMany(PurchaseOrderLine::class); 
    }

    // Convenience
    public function scopeForProvider($q, $providerId) { 
        return $q->where('buyer_provider_id', $providerId); 
    }
}
