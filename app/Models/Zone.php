<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;

class Zone extends Model
{
    use BelongsToCompany;

    protected $fillable = ["name"];

    public function customers()
    {
        return $this->hasMany(Customer::class);
    }
}
