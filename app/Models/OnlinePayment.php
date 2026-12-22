<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;

class OnlinePayment extends Model
{
    use BelongsToCompany;

    protected $fillable = ["customer_id", "gateway_payment_id", "amount", "status"];

    protected function casts(): array
    {
        return ["amount" => "integer"];
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }
}
