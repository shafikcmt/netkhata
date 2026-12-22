<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;

class Package extends Model
{
    use BelongsToCompany;

    protected $fillable = ["name", "speed_mbps", "price"];

    public function customers()
    {
        return $this->hasMany(Customer::class);
    }
}
