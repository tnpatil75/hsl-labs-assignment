<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Contracts\HasUuid;
use App\Enums\GenderType;
use App\Enums\RecordStatus;

class Patient extends Model
{
    use SoftDeletes, HasUuid;

    protected $fillable = [
        'uuid',
        'user_id',
        'primary_provider_id',
        'gender',
        'dob',
        'surgery_date',
        'phone',
        'code',
        'status',
        'meta',
        'ship_line1',
        'ship_line2',
        'ship_city',
        'ship_state',
        'ship_postal_code',
        'ship_country_code',
    ];
    
    protected $casts = [
        'gender'     => GenderType::class,
        'status'     => RecordStatus::class,
        'dob'        => 'date',
        'surgery_date' => 'date',
        'meta'       => 'array',
        'deleted_at' => 'datetime',
    ];

    public function user() { 
        return $this->belongsTo(User::class); 
    }
    
    public function provider() { 
        return $this->belongsTo(Provider::class, 'primary_provider_id'); 
    }
    
    public function subscriptions() { 
        return $this->hasMany(Subscription::class); 
    }
    
    public function orders() { 
        return $this->hasMany(Order::class); 
    }
    
    public function invoices() { 
        return $this->hasMany(Invoice::class); 
    }
    
    public function payments() { 
        return $this->hasMany(Payment::class); 
    }
}
