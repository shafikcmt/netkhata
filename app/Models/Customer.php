<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    use BelongsToCompany;

    protected $fillable = ["user_id", "zone_id", "package_id", "router_id", "name", "phone", "address", "pppoe_username", "billing_day", "active", "line_status"];

    protected $attributes = ["line_status" => "active", "active" => true];

    protected function casts(): array
    {
        return ["active" => "boolean", "billing_day" => "integer"];
    }

    public function zone()
    {
        return $this->belongsTo(Zone::class);
    }

    public function package()
    {
        return $this->belongsTo(Package::class);
    }

    public function router()
    {
        return $this->belongsTo(Router::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    /** Unpaid amount in paisa. */
    public function due(): int
    {
        return (int) $this->invoices()->sum(\Illuminate\Support\Facades\DB::raw("amount - paid"));
    }

    /** Verified money not yet used by any invoice. */
    public function credit(): int
    {
        return (int) $this->payments()->where("status", "verified")->sum("amount") - (int) $this->invoices()->sum("paid");
    }
}
