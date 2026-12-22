<?php

namespace App\Models\Concerns;

use App\Models\Company;
use App\Support\Tenant;
use Illuminate\Database\Eloquent\Builder;

/**
 * Every query is limited to the current company.
 * With no current company nothing matches, so a missing scope can never leak data.
 */
trait BelongsToCompany
{
    public static function bootBelongsToCompany(): void
    {
        static::addGlobalScope('company', function (Builder $query) {
            $query->where($query->getModel()->getTable().'.company_id', app(Tenant::class)->id() ?? 0);
        });

        static::creating(function ($model) {
            $model->company_id ??= app(Tenant::class)->id();
        });
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }
}
