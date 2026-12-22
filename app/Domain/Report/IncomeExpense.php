<?php
declare(strict_types=1);

namespace App\Domain\Report;

/** Cash basis: income counts in the month the money was received. */
final class IncomeExpense
{
    /**
     * @param array<int, array{date:string, amount:int}> $payments paisa
     * @param array<int, array{date:string, amount:int}> $expenses paisa
     * @return array<string, array{income:int, expense:int, profit:int}> keyed by "YYYY-MM", oldest first
     */
    public static function monthly(array $payments, array $expenses): array
    {
        $months = [];
        foreach (['income' => $payments, 'expense' => $expenses] as $kind => $rows) {
            foreach ($rows as $row) {
                $month = substr($row['date'], 0, 7);
                $months[$month] ??= ['income' => 0, 'expense' => 0, 'profit' => 0];
                $months[$month][$kind] += $row['amount'];
            }
        }
        foreach ($months as &$total) {
            $total['profit'] = $total['income'] - $total['expense'];
        }
        unset($total);
        ksort($months);

        return $months;
    }
}
