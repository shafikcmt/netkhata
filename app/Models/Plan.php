<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Plan extends Model
{
    protected $fillable = ['name', 'max_customers', 'monthly_fee'];

    public function companies()
    {
        return $this->hasMany(Company::class);
    }
}
