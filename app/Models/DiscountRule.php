<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Contracts\HasUuid;
use App\Enums\RecordStatus;
use App\Enums\DiscountScope;

class DiscountRule extends Model
{
    use SoftDeletes, HasUuid;

    protected $fillable = [
        'uuid','provider_id','name','code','description','scope','product_id',
        'discount_type','discount_value_cents','discount_value_bps',
        'max_discount_cents','min_order_subtotal_cents',
        'starts_at','ends_at','start_ts','end_ts',
        'status','auto_apply','is_stackable',
        'per_patient_limit','total_usage_limit','current_usage_count','meta'
    ];

    protected $casts = [
        'status'       => RecordStatus::class,
        'scope'        => DiscountScope::class,
        'starts_at'    => 'datetime',
        'ends_at'      => 'datetime',
        'auto_apply'   => 'bool',
        'is_stackable' => 'bool',
        'meta'         => 'array',
        'deleted_at'   => 'datetime',
    ];

    public function provider() { 
        return $this->belongsTo(Provider::class); 
    }
    
    public function product() { 
        return $this->belongsTo(Product::class); 
    }
}
