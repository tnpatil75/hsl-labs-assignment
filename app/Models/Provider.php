<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Contracts\HasUuid;
use App\Enums\ProviderType;
use App\Enums\RecordStatus;

class Provider extends Model
{
    use SoftDeletes, HasUuid;

    protected $fillable = ['uuid','name','code','type','status','owner_user_id','meta'];
    
    protected $casts = [
        'type'       => ProviderType::class,
        'status'     => RecordStatus::class,
        'meta'       => 'array',
        'deleted_at' => 'datetime',
    ];

    // Relations
    public function owner() { 
        return $this->belongsTo(User::class, 'owner_user_id'); 
    }
    
    public function locations() { 
        return $this->hasMany(Location::class); 
    }
    
    public function patients() { 
        return $this->hasMany(Patient::class, 'primary_provider_id');
    }
    
    public function products() { 
        return $this->hasMany(Product::class); 
    }
    
    public function inventories() { 
        return $this->hasMany(Inventory::class); 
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
    
    public function taxRates() { 
        return $this->hasMany(TaxRate::class); 
    }
    
    public function discountRules() { 
        return $this->hasMany(DiscountRule::class); 
    }
    
    public function staffAssignments() { 
        return $this->hasMany(StaffAssignment::class); 
    }
}
