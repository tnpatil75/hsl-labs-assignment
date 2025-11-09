<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Contracts\HasUuid;
use App\Enums\RecordStatus;

class TaxRate extends Model
{
    use HasUuid;

    protected $fillable = [
        'uuid','provider_id','tax_code','name','rate_bps','is_inclusive',
        'valid_from','valid_to','start_date','end_date','status','country','state_code','meta'
    ];

    protected $casts = [
        'status'     => RecordStatus::class,
        'is_inclusive'=> 'bool',
        'valid_from' => 'date',
        'valid_to'   => 'date',
        'start_date' => 'date',
        'end_date'   => 'date',
        'meta'       => 'array',
    ];

    public function provider() { 
        return $this->belongsTo(Provider::class); 
    }
    
    public function orderLines() { 
        return $this->hasMany(OrderLine::class);
    }
}
