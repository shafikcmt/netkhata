<?php

namespace App\Services;

use App\Domain\Billing\Invoice as InvoiceValue;
use App\Domain\Line\LinePolicy;
use App\Domain\Line\LineStatus;
use App\Jobs\ProcessLineTask;
use App\Jobs\SendSms;
use App\Models\Customer;
use App\Models\LineTask;
use App\Support\Tenant;
use DateTimeImmutable;

class LineService
{
    public function __construct(private Tenant $tenant) {}

    /** Switch the line off or on if the bills say so. */
    public function evaluate(Customer $customer): void
    {
        $company = $this->tenant->company();
        if (! $customer->active) {
            return;
        }

        $invoices = $customer->invoices()->whereColumn('paid', '<', 'amount')->get()
            ->map(fn ($i) => new InvoiceValue($i->period, $i->amount, new DateTimeImmutable($i->due_date->format('Y-m-d')), $i->paid))
            ->all();

        $change = LinePolicy::change(
            LineStatus::from($customer->line_status),
            $invoices,
            now()->toDateTimeImmutable(),
            $company->grace_days,
        );

        // Restoring is always allowed; suspending only when the company wants it automatic.
        if ($change === null || ($change === LineStatus::Suspended && ! $company->auto_suspend)) {
            return;
        }
        $this->set($customer, $change);
        if ($change === LineStatus::Suspended) {
            SendSms::dispatch($company->id, $customer->phone,
                "{$company->name}: বিল বাকি থাকায় আপনার ইন্টারনেট লাইন বন্ধ করা হচ্ছে। বিল দিলে আবার চালু হবে।")->afterCommit();
        }
    }

    public function set(Customer $customer, LineStatus $target): void
    {
        $customer->update(['line_status' => $target->value]);

        LineTask::where('customer_id', $customer->id)->where('state', '!=', 'done')->delete();
        $task = LineTask::create(['customer_id' => $customer->id, 'target' => $target->value, 'state' => 'pending']);

        ProcessLineTask::dispatch($task->id, $customer->company_id)->afterCommit();
    }
}
