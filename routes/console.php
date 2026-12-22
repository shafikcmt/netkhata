<?php

use App\Domain\Access\Role;
use App\Jobs\ProcessLineTask;
use App\Models\Company;
use App\Models\Customer;
use App\Models\LineTask;
use App\Models\OnlinePayment;
use App\Models\User;
use App\Services\BillingService;
use App\Services\LineService;
use App\Services\OnlinePayments;
use App\Services\SmsService;
use App\Support\Money;
use App\Support\Tenant;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

$eachCompany = function (Closure $work) {
    Company::where('status', 'active')->each(function (Company $company) use ($work) {
        // One company's failure must not stop the others.
        rescue(fn () => app(Tenant::class)->run($company, fn () => $work($company)));
    });
};

Artisan::command('billing:generate {period?}', function () use ($eachCompany) {
    $period = $this->argument('period') ?? now()->format('Y-m');
    $eachCompany(fn ($c) => $this->info("{$c->name}: ".app(BillingService::class)->generate($period)));
})->purpose('Create the monthly invoices');

Artisan::command('lines:evaluate', function () use ($eachCompany) {
    $eachCompany(fn () => Customer::where('active', true)->each(fn ($c) => app(LineService::class)->evaluate($c)));
})->purpose('Suspend overdue lines and restore paid ones');

Artisan::command('lines:retry', function () {
    LineTask::withoutGlobalScope('company')->where('state', 'pending')->where('updated_at', '<', now()->subMinutes(2))
        ->each(fn ($t) => ProcessLineTask::dispatch($t->id, $t->company_id));
})->purpose('Try router changes that have not gone through');

Artisan::command('sms:remind', function () use ($eachCompany) {
    $eachCompany(function ($company) {
        Customer::where('active', true)->each(function ($customer) use ($company) {
            // Two days before the due date, and on the due date.
            $soon = $customer->invoices()->whereColumn('paid', '<', 'amount')
                ->where(fn ($q) => $q->whereDate('due_date', today())->orWhereDate('due_date', today()->addDays(2)))
                ->first();
            if ($soon) {
                app(SmsService::class)->send($customer->phone, "{$company->name}: আপনার ইন্টারনেট বিল ".
                    Money::format($customer->due()).' বাকি। শেষ তারিখ '.$soon->due_date->format('d/m/Y').'।');
            }
        });
    });
})->purpose('Remind customers about bills');

// A customer may pay and close the page before coming back.
Artisan::command('payments:reconcile', function () use ($eachCompany) {
    $eachCompany(function () {
        OnlinePayment::where('status', 'started')->whereBetween('created_at', [now()->subDay(), now()->subMinutes(10)])
            ->each(fn ($p) => rescue(fn () => app(OnlinePayments::class)->complete($p)));
    });
})->purpose('Finish bKash payments that never returned');

Schedule::command('payments:reconcile')->everyTenMinutes()->withoutOverlapping();
Schedule::command('billing:generate')->monthlyOn(1, '00:30')->withoutOverlapping();
Schedule::command('lines:evaluate')->dailyAt('01:00')->withoutOverlapping();
Schedule::command('lines:retry')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('sms:remind')->dailyAt('10:00')->withoutOverlapping();

Artisan::command('netkhata:super-admin', function () {
    $email = $this->ask('Email');
    $password = $this->secret('Password (8 characters or more)');
    if (! filter_var($email, FILTER_VALIDATE_EMAIL) || strlen((string) $password) < 8) {
        $this->error('Give a valid email and a password of at least 8 characters.');

        return 1;
    }
    User::updateOrCreate(['email' => $email], [
        'name' => 'Super Admin', 'password' => $password, 'role' => Role::SuperAdmin, 'company_id' => null, 'active' => true,
    ]);
    $this->info('Super admin saved.');
})->purpose('Create or reset the platform owner login');
