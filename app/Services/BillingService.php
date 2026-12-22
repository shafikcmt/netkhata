<?php

namespace App\Services;

use App\Domain\Billing\BillingRules;
use App\Domain\Billing\Invoice as InvoiceValue;
use App\Domain\Billing\MonthlyInvoices;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Payment;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;

class BillingService
{
    public function __construct(private LineService $lines) {}

    /** Create the missing invoices of a month. Returns how many were made. */
    public function generate(string $period, ?Customer $only = null): int
    {
        $customers = Customer::with('package')->where('active', true)
            ->when($only, fn ($q) => $q->whereKey($only->id))->get();

        $missing = MonthlyInvoices::missing(
            $period,
            $customers->map(fn ($c) => [
                'id' => $c->id, 'price' => (int) $c->package->price, 'billing_day' => $c->billing_day, 'active' => $c->active,
            ])->all(),
            Invoice::where('period', $period)->pluck('customer_id')->all(),
        );

        $today = now()->startOfDay();
        foreach ($missing as $customerId => $invoice) {
            $customer = $customers->firstWhere('id', $customerId);
            DB::transaction(function () use ($customer, $invoice, $today) {
                $created = Invoice::firstOrCreate(
                    ['customer_id' => $customer->id, 'period' => $invoice->period],
                    // A bill made late is not overdue the moment it appears.
                    ['amount' => $invoice->amount, 'due_date' => max($invoice->dueDate->format('Y-m-d'), $today->format('Y-m-d'))],
                );
                if ($created->wasRecentlyCreated) {
                    $this->settle($customer);
                }
            });
        }

        return count($missing);
    }

    /** @param array{amount:int, method:string, trx_id?:?string, collected_by?:?int, note?:?string, status?:string} $data */
    public function pay(Customer $customer, array $data): Payment
    {
        return DB::transaction(function () use ($customer, $data) {
            $payment = Payment::create($data + ['customer_id' => $customer->id, 'status' => 'verified', 'received_at' => now()]);
            if ($payment->status === 'verified') {
                $this->settle($customer);
            }

            return $payment;
        });
    }

    /** Approve or reject a payment the customer reported. Only a pending one changes. */
    public function review(Payment $payment, bool $approve): bool
    {
        return DB::transaction(function () use ($payment, $approve) {
            $changed = Payment::whereKey($payment->id)->where('status', 'pending')
                ->update(['status' => $approve ? 'verified' : 'rejected']);
            if ($changed && $approve) {
                $this->settle($payment->customer);
            }

            return (bool) $changed;
        });
    }

    /** Use the customer's unused money on the oldest unpaid bills, then check the line. */
    public function settle(Customer $customer): void
    {
        DB::transaction(function () use ($customer) {
            Customer::whereKey($customer->id)->lockForUpdate()->first();

            $open = $customer->invoices()->whereColumn('paid', '<', 'amount')->orderBy('period')->get();
            $credit = $customer->credit();
            if ($credit > 0 && $open->isNotEmpty()) {
                $result = BillingRules::allocate($open->map(fn ($i) => new InvoiceValue(
                    $i->period, $i->amount, new DateTimeImmutable($i->due_date->format('Y-m-d')), $i->paid,
                ))->all(), $credit);
                foreach ($result['invoices'] as $value) {
                    $open->firstWhere('period', $value->period)->update(['paid' => $value->paid]);
                }
            }

            $this->lines->evaluate($customer->refresh());
        });
    }
}
