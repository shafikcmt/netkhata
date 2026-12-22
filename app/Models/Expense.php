<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;

class Expense extends Model
{
    use BelongsToCompany;

    protected $fillable = ["category", "amount", "spent_on", "note"];

    protected function casts(): array
    {
        return ["spent_on" => "date:Y-m-d", "amount" => "integer"];
    }
}
