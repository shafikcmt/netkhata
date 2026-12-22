<?php
declare(strict_types=1);

namespace App\Domain\Billing;

final class MonthlyInvoices
{
    /**
     * Invoices still missing for a period. Safe to run again: billed customers are skipped.
     *
     * @param array<int, array{id:int, price:int, billing_day:int, active:bool}> $customers price in paisa
     * @param int[] $alreadyBilled customer ids that have an invoice for the period
     * @return array<int, Invoice> keyed by customer id
     */
    public static function missing(string $period, array $customers, array $alreadyBilled): array
    {
        $billed = array_flip($alreadyBilled);
        $invoices = [];
        foreach ($customers as $customer) {
            if ($customer['active'] && $customer['price'] > 0 && !isset($billed[$customer['id']])) {
                $invoices[$customer['id']] = new Invoice(
                    $period,
                    $customer['price'],
                    BillingRules::dueDate($period, $customer['billing_day']),
                );
            }
        }

        return $invoices;
    }
}
