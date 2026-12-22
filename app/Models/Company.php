<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Company extends Model
{
    protected $fillable = [
        'name', 'subdomain', 'plan_id', 'phone', 'address', 'status',
        'grace_days', 'auto_suspend', 'bkash', 'sms',
    ];

    protected $hidden = ['bkash', 'sms'];

    protected $attributes = ['status' => 'active', 'grace_days' => 3, 'auto_suspend' => true];

    protected function casts(): array
    {
        return [
            'grace_days' => 'integer',
            'auto_suspend' => 'boolean',
            'bkash' => 'encrypted:array',
            'sms' => 'encrypted:array',
        ];
    }

    public function plan()
    {
        return $this->belongsTo(Plan::class);
    }

    public function users()
    {
        return $this->hasMany(User::class);
    }
}
