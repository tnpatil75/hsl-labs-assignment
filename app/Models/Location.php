<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Contracts\HasUuid;

class Location extends Model
{
    use HasUuid;

    protected $fillable = ['uuid','provider_id','name','line1','line2','city','state','postal_code','country','meta'];
    protected $casts = ['meta' => 'array'];

    public function provider() { 
        return $this->belongsTo(Provider::class);
    }
    
    public function inventories() { 
        return $this->hasMany(Inventory::class); 
    }
}
