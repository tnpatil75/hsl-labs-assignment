<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Contracts\HasUuid;
use App\Enums\RenewalStatus;
use App\Enums\RenewalKind;

class RenewalEvent extends Model
{
    use HasUuid;

    protected $fillable = [
        'uuid','subscription_id','patient_id','provider_id',
        'order_id','invoice_id','status','kind','attempt_no','max_retries',
        'scheduled_for','started_at','finished_at','next_run_at',
        'error_code','error_message','meta'
    ];

    protected $casts = [
        'status'       => RenewalStatus::class,
        'kind'         => RenewalKind::class,
        'scheduled_for'=> 'datetime',
        'started_at'   => 'datetime',
        'finished_at'  => 'datetime',
        'next_run_at'  => 'datetime',
        'meta'         => 'array',
    ];

    public function subscription() { 
        return $this->belongsTo(Subscription::class); 
    }
    
    public function provider() { 
        return $this->belongsTo(Provider::class); 
    }
    
    public function patient() { 
        return $this->belongsTo(Patient::class); 
    }
    
    public function order() { 
        return $this->belongsTo(Order::class); 
    }
    
    public function invoice() { 
        return $this->belongsTo(Invoice::class); 
    }
}
