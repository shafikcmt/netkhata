<?php
declare(strict_types=1);

namespace App\Domain\Access;

/** Who may see a customer's bills and record. */
final class CustomerAccess
{
    /**
     * @param array{id:int, role:Role, company_id:?int, zone_id:?int} $user
     * @param array{user_id:?int, company_id:int, zone_id:?int} $customer
     */
    public static function canView(array $user, array $customer): bool
    {
        if ($user['role'] === Role::SuperAdmin) {
            return false; // manages companies, not their customers
        }
        if ($user['company_id'] !== $customer['company_id']) {
            return false;
        }

        return match ($user['role']) {
            Role::IspAdmin => true,
            Role::Collector => $user['zone_id'] !== null && $user['zone_id'] === $customer['zone_id'],
            Role::Customer => $user['id'] === $customer['user_id'],
        };
    }
}
