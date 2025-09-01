<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VendorStatement extends Model
{
    protected $fillable = [
        'vendor_id','period_start','period_end','currency',
        'gross_sales','refunds','net_sales',
        'commission_rate','commission_amount','adjustments',
        'payout_due','status','generated_at',
    ];

    protected $casts = [
        'period_start'      => 'datetime',
        'period_end'        => 'datetime',
        'generated_at'      => 'datetime',
        'gross_sales'       => 'decimal:2',
        'refunds'           => 'decimal:2',
        'net_sales'         => 'decimal:2',
        'commission_rate'   => 'decimal:2',
        'commission_amount' => 'decimal:2',
        'adjustments'       => 'decimal:2',
        'payout_due'        => 'decimal:2',
    ];

    public function vendor(): BelongsTo { return $this->belongsTo(Vendor::class); }
    public function items(): HasMany { return $this->hasMany(VendorStatementItem::class, 'statement_id'); }
    public function payouts(): HasMany { return $this->hasMany(VendorPayout::class, 'statement_id'); }

    public function getItemsTotalAttribute(): string {
        $sum = $this->items()->sum('amount');
        return number_format((float)$sum, 2, '.', '');
    }

    public function getRemainingDueAttribute(): string {
        $paid = $this->payouts()->whereIn('status', ['processing','paid'])->sum('amount');
        $rem = ((float)$this->payout_due) - (float)$paid;
        return number_format($rem, 2, '.', '');
    }

    public function scopeForVendor($q, $vendorId) { return $q->where('vendor_id', $vendorId); }
    public function scopeForPeriod($q, $start, $end) { return $q->whereDate('period_start',$start)->whereDate('period_end',$end); }
    public function scopeStatus($q, $status) { return $q->where('status', $status); }
}
