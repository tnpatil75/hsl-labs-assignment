<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Contracts\HasUuid;
use App\Enums\SubscriptionStatus;

class Subscription extends Model
{
    use HasUuid;

    protected $fillable = [
        'uuid','patient_id','product_id','provider_id','surgery_date','preop_offset_days',
        'duration_months','cadence_months','qty','unit_price_cents','status','auto_renew',
        'notifications_enabled','discount_type','discount_value_cents','discount_value_bps',
        'next_renewal_at','last_renewed_at','completed_at','meta'
    ];

    protected $casts = [
        'status'                => SubscriptionStatus::class,
        'qty'                   => 'integer',
        'unit_price_cents'      => 'integer',
        'discount_value_cents'  => 'integer',
        'discount_value_bps'    => 'integer',
        'surgery_date'          => 'date',
        'start_date'            => 'date',
        'end_date'              => 'date',
        'next_renewal_at'       => 'date',
        'last_renewed_at'       => 'date',
        'completed_at'          => 'date',
        'auto_renew'            => 'bool',
        'notifications_enabled' => 'bool',
        'meta'                  => 'array',
    ];

    // Relations
    public function patient() { 
        return $this->belongsTo(Patient::class); 
    }
    
    public function product() { 
        return $this->belongsTo(Product::class); 
    }
    
    public function provider() { 
        return $this->belongsTo(Provider::class); 
    }
    
    public function orders() { 
        return $this->hasMany(Order::class); 
    }
    
    public function renewals() { 
        return $this->hasMany(RenewalEvent::class); 
    }
}
