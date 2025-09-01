<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VendorPayout extends Model
{
    protected $fillable = [
        'vendor_id','statement_id','amount','currency',
        'status','method','reference',
        'requested_at','scheduled_at','paid_at','notes',
    ];

    protected $casts = [
        'amount'       => 'decimal:2',
        'requested_at' => 'datetime',
        'scheduled_at' => 'datetime',
        'paid_at'      => 'datetime',
    ];

    public function vendor(): BelongsTo { return $this->belongsTo(Vendor::class); }
    public function statement(): BelongsTo { return $this->belongsTo(VendorStatement::class); }
}
