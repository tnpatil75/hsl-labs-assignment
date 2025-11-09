<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Contracts\HasUuid;

class StaffAssignment extends Model
{
    use HasUuid;

    protected $fillable = [
        'uuid',
        'user_id',
        'provider_id',
        'location_id',
        'is_active',
        'meta',
    ];

    protected $casts = [
        'meta' => 'array',
        'is_active' => 'boolean',
    ];

    public function scopeActive($q) { 
        return $q->whereNull('ends_at'); 
    }
    
    public function scopeForProvider($q, $providerId) { 
        return $q->where('provider_id', $providerId); 
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function provider()
    {
        return $this->belongsTo(Provider::class);
    }

    public function location()
    {
        return $this->belongsTo(Location::class);
    }
}
