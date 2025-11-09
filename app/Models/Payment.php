<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Contracts\HasUuid;
use App\Enums\PaymentStatus;
use App\Enums\PaymentMethod;

class Payment extends Model
{
    use HasUuid;

    protected $fillable = [
        'uuid','invoice_id','order_id','provider_id','patient_id','status','method',
        'currency','amount_cents','processor_txn_id','processed_at','meta'
    ];

    protected $casts = [
        'status'       => PaymentStatus::class,
        'method'       => PaymentMethod::class,
        'processed_at' => 'datetime',
        'meta'         => 'array',
    ];

      // Accessor ensures $payment->status is always a string
    public function getStatusAttribute($value)
    {
        return $value instanceof PaymentStatus ? $value->value : (string) $value;
    }

    // Optional mutator to accept both enum and string
    public function setStatusAttribute($value): void
    {
        $this->attributes['status'] = $value instanceof PaymentStatus ? $value->value : (string) $value;
    }

    public function invoice() { 
        return $this->belongsTo(Invoice::class);
    }
    
    public function order() { 
        return $this->belongsTo(Order::class); 
    }
    
    public function provider() { 
        return $this->belongsTo(Provider::class); 
    }
    
    public function patient() { 
        return $this->belongsTo(Patient::class); 
    }
}
