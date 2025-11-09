<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Contracts\HasUuid;
use App\Enums\OrderStatus;
use App\Enums\PaymentState;

class Order extends Model
{
    use HasUuid;

    protected $fillable = [
        'uuid','provider_id','patient_id','subscription_id','status','payment_status',
        'currency','subtotal_cents','discount_cents','tax_cents','shipping_cents','total_cents',
        'discount_type','discount_value_cents','discount_value_bps','meta'
    ];

    protected $casts = [
        'status'         => OrderStatus::class,
        'payment_status' => PaymentState::class,
        'meta'           => 'array',
    ];

    // Relations
    public function provider() { 
        return $this->belongsTo(Provider::class); 
    }
    
    public function patient() { 
        return $this->belongsTo(Patient::class); 
    }
    
    public function subscription() { 
        return $this->belongsTo(Subscription::class); 
    }
    
    public function lines() { 
        return $this->hasMany(OrderLine::class); 
    }
    
    public function invoice() { 
        return $this->hasOne(Invoice::class); 
    }
    
    public function payments() { 
        return $this->hasMany(Payment::class); 
    }
}
