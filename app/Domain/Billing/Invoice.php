<?php
declare(strict_types=1);

namespace App\Domain\Billing;

use DateTimeImmutable;
use InvalidArgumentException;

/** Amounts are integer paisa. */
final class Invoice
{
    public function __construct(
        public readonly string $period,   // "2026-12"
        public readonly int $amount,
        public readonly DateTimeImmutable $dueDate,
        public readonly int $paid = 0,
    ) {
        if ($amount < 0 || $paid < 0 || $paid > $amount) {
            throw new InvalidArgumentException('Invalid invoice amounts.');
        }
    }

    public function balance(): int
    {
        return $this->amount - $this->paid;
    }

    public function withPayment(int $paisa): self
    {
        return new self($this->period, $this->amount, $this->dueDate, $this->paid + $paisa);
    }
}
