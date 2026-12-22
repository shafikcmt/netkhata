<?php
declare(strict_types=1);

namespace App\Domain\Billing;

use DateTimeImmutable;
use InvalidArgumentException;

final class BillingRules
{
    /** Due date in the given month; day 31 becomes the last day of shorter months. */
    public static function dueDate(string $period, int $billingDay): DateTimeImmutable
    {
        if (preg_match('/\A\d{4}-(0[1-9]|1[0-2])\z/', $period) !== 1 || $billingDay < 1 || $billingDay > 31) {
            throw new InvalidArgumentException('Invalid period or billing day.');
        }
        $first = new DateTimeImmutable($period . '-01');
        $day = min($billingDay, (int) $first->format('t'));

        return $first->setDate((int) $first->format('Y'), (int) $first->format('n'), $day);
    }

    /**
     * Overdue starts the day after due date + grace days.
     * Pass $today in the company's timezone (Asia/Dhaka).
     *
     * @param Invoice[] $invoices
     */
    public static function hasOverdue(array $invoices, DateTimeImmutable $today, int $graceDays): bool
    {
        $todayDate = $today->format('Y-m-d');
        foreach ($invoices as $invoice) {
            $lastDay = $invoice->dueDate->modify("+{$graceDays} days")->format('Y-m-d');
            if ($invoice->balance() > 0 && $todayDate > $lastDay) {
                return true;
            }
        }

        return false;
    }

    /**
     * Apply a payment to the oldest invoices first.
     *
     * @param Invoice[] $invoices
     * @return array{invoices: Invoice[], credit: int} credit is the unused advance
     */
    public static function allocate(array $invoices, int $paisa): array
    {
        if ($paisa <= 0) {
            throw new InvalidArgumentException('Payment must be positive.');
        }
        usort($invoices, fn (Invoice $a, Invoice $b) => $a->period <=> $b->period);

        foreach ($invoices as $i => $invoice) {
            $part = min($paisa, $invoice->balance());
            if ($part > 0) {
                $invoices[$i] = $invoice->withPayment($part);
                $paisa -= $part;
            }
        }

        return ['invoices' => $invoices, 'credit' => $paisa];
    }
}
