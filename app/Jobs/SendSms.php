<?php

namespace App\Jobs;

use App\Models\Company;
use App\Services\SmsService;
use App\Support\Tenant;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Queued, so a slow SMS provider never holds up a payment. */
class SendSms implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $companyId, public string $phone, public string $message) {}

    public function handle(Tenant $tenant, SmsService $sms): void
    {
        $tenant->run(Company::findOrFail($this->companyId), fn () => $sms->send($this->phone, $this->message));
    }
}
