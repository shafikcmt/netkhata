<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Subscription money an ISP pays to the platform. */
class CompanyFee extends Model
{
    protected $fillable = ['company_id', 'period', 'amount', 'paid_on', 'note'];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }
}
