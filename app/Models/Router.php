<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;

class Router extends Model
{
    use BelongsToCompany;

    protected $fillable = ["name", "mode", "host", "port", "username", "password", "use_tls"];

    protected $hidden = ["password"];

    protected function casts(): array
    {
        return ["password" => "encrypted", "use_tls" => "boolean"];
    }
}
