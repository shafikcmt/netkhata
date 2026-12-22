<?php
declare(strict_types=1);

namespace App\Domain\Tenancy;

final class PlanLimit
{
    /** A null limit means unlimited. */
    public static function canAddCustomer(int $activeCustomers, ?int $maxCustomers): bool
    {
        return $maxCustomers === null || $activeCustomers < $maxCustomers;
    }
}
