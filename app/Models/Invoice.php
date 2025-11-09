<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Contracts\HasUuid;
use App\Enums\InvoiceStatus;

class Invoice extends Model
{
    use HasUuid;

    protected $fillable = [
        'uuid','order_id','subscription_id','provider_id','patient_id','status',
        'invoice_no','issued_at','due_at','currency','amount_due_cents','amount_paid_cents','balance_cents','meta'
    ];

    protected $casts = [
        'status'   => InvoiceStatus::class,
        'issued_at'=> 'date',
        'due_at'   => 'date',
        'meta'     => 'array',
    ];

     // Accessor ensures reading $invoice->status returns a string
    public function getStatusAttribute($value)
    {
        // When cast is applied, $value is an InvoiceStatus; otherwise it's already a string
        return $value instanceof InvoiceStatus ? $value->value : (string) $value;
    }

    // (Optional) Mutator lets us set either enum or string
    public function setStatusAttribute($value): void
    {
        $this->attributes['status'] = $value instanceof InvoiceStatus ? $value->value : (string) $value;
    }

    public function order() { 
        return $this->belongsTo(Order::class); 
    }
    
    public function subscription() { 
        return $this->belongsTo(Subscription::class); 
    }
    
    public function provider() { 
        return $this->belongsTo(Provider::class); 
    }
    
    public function patient() { 
        return $this->belongsTo(Patient::class); 
    }

    public function payments() { 
        return $this->hasMany(Payment::class); 
    }
}
