<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    use BelongsToCompany;

    protected $fillable = ["customer_id", "period", "amount", "paid", "due_date"];

    protected $attributes = ["paid" => 0];

    protected function casts(): array
    {
        return ["due_date" => "date:Y-m-d", "amount" => "integer", "paid" => "integer"];
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }
}
