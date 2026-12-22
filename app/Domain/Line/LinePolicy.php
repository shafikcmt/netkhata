<?php
declare(strict_types=1);

namespace App\Domain\Line;

use App\Domain\Billing\BillingRules;
use App\Domain\Billing\Invoice;
use DateTimeImmutable;

final class LinePolicy
{
    /**
     * The new status if the line must change, otherwise null.
     *
     * @param Invoice[] $invoices
     */
    public static function change(LineStatus $current, array $invoices, DateTimeImmutable $today, int $graceDays): ?LineStatus
    {
        $wanted = BillingRules::hasOverdue($invoices, $today, $graceDays)
            ? LineStatus::Suspended
            : LineStatus::Active;

        return $wanted === $current ? null : $wanted;
    }
}
