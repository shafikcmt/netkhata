<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;

class LineTask extends Model
{
    use BelongsToCompany;

    protected $fillable = ["customer_id", "target", "state", "attempts", "last_error", "done_by", "done_at"];

    protected function casts(): array
    {
        return ["done_at" => "datetime", "attempts" => "integer"];
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }
}
