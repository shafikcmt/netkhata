<?php

namespace App\Support;

use App\Models\Company;

/** The company the current request or job works for. */
class Tenant
{
    private ?Company $company = null;

    public function set(?Company $company): void
    {
        $this->company = $company;
    }

    public function company(): ?Company
    {
        return $this->company;
    }

    public function id(): ?int
    {
        return $this->company?->id;
    }

    public function run(Company $company, callable $callback): mixed
    {
        $previous = $this->company;
        $this->company = $company;
        try {
            return $callback();
        } finally {
            $this->company = $previous;
        }
    }
}
