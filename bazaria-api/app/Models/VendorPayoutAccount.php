<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VendorPayoutAccount extends Model
{
    protected $fillable = [
        'vendor_id',
        'account_holder',
        'country',
        'currency',
        'bank_name',
        'bank_address',
        'swift_code',
        'iban',
    ];
 protected $casts = [
        'account_holder' => 'encrypted',
        'bank_address'   => 'encrypted',
        'swift_code'     => 'encrypted',
        'iban'           => 'encrypted',
    ];
    public function vendor()
    {
        return $this->belongsTo(Vendor::class);
    }
}
