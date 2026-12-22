<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;

class SmsLog extends Model
{
    use BelongsToCompany;

    protected $fillable = ["phone", "message", "status", "error"];
}
