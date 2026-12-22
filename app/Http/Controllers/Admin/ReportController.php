<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Report\IncomeExpense;
use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class ReportController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $year = min(max($request->integer('year', now()->year), 2000), 2100);
        $from = "$year-01-01";
        $to = "$year-12-31";

        $rows = fn ($query, string $column) => $query->get([$column, 'amount'])
            ->map(fn ($r) => ['date' => $r->{$column}->format('Y-m-d'), 'amount' => $r->amount])->all();

        $months = IncomeExpense::monthly(
            $rows(Payment::where('status', 'verified')->whereDate('received_at', '>=', $from)->whereDate('received_at', '<=', $to), 'received_at'),
            $rows(Expense::whereDate('spent_on', '>=', $from)->whereDate('spent_on', '<=', $to), 'spent_on'),
        );

        $zones = Invoice::query()
            ->join('customers', 'customers.id', '=', 'invoices.customer_id')
            ->leftJoin('zones', 'zones.id', '=', 'customers.zone_id')
            ->whereColumn('invoices.paid', '<', 'invoices.amount')
            ->groupBy('zones.name')
            ->get(['zones.name as zone', DB::raw('SUM(invoices.amount - invoices.paid) as due'),
                DB::raw('COUNT(DISTINCT invoices.customer_id) as customers')]);

        return Inertia::render('admin/reports', [
            'year' => $year,
            'months' => collect($months)->map(fn ($m, $key) => ['month' => $key] + $m)->values(),
            'zones' => $zones->map(fn ($z) => ['zone' => $z->zone ?? 'জোন ছাড়া', 'due' => (int) $z->due, 'customers' => (int) $z->customers]),
        ]);
    }
}
