<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;

class Complaint extends Model
{
    use BelongsToCompany;

    protected $fillable = ["customer_id", "type", "package_id", "message", "status", "reply"];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function package()
    {
        return $this->belongsTo(Package::class);
    }
}
