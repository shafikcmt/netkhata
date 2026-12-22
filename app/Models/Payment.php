<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    use BelongsToCompany;

    protected $fillable = ["customer_id", "amount", "method", "status", "trx_id", "collected_by", "received_at", "note"];

    protected function casts(): array
    {
        return ["received_at" => "datetime", "amount" => "integer"];
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function collector()
    {
        return $this->belongsTo(User::class, "collected_by");
    }
}
