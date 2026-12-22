<?php
declare(strict_types=1);

spl_autoload_register(function (string $class): void {
    if (str_starts_with($class, 'App\\')) {
        require __DIR__ . '/../app/' . str_replace('\\', '/', substr($class, 4)) . '.php';
    }
});

use App\Domain\Billing\{BillingRules, Invoice};
use App\Domain\Line\{LinePolicy, LineStatus};
use App\Domain\Router\{LineResult, ManualDriver, MikrotikPppoeDriver, RouterException, RouterOsClient};
use App\Domain\Tenancy\Subdomain;

$passed = 0;
$failed = 0;
function check(string $name, bool $ok): void
{
    global $passed, $failed;
    $ok ? $passed++ : $failed++;
    if (!$ok) {
        echo "FAIL: {$name}\n";
    }
}
function throws(callable $fn, string $class): bool
{
    try {
        $fn();
    } catch (Throwable $e) {
        return $e instanceof $class;
    }

    return false;
}
function day(string $date): DateTimeImmutable
{
    return new DateTimeImmutable($date);
}
function sentence(string ...$words): string
{
    $out = '';
    foreach ($words as $word) {
        $out .= RouterOsClient::encodeLength(strlen($word)) . $word;
    }

    return $out . "\0";
}
/** A client whose router replies are queued in advance. */
function fakeRouter(string $replies): array
{
    static $open = []; // keep the router end open even when the caller ignores it
    [$client, $router] = stream_socket_pair(STREAM_PF_UNIX, STREAM_SOCK_STREAM, STREAM_IPPROTO_IP);
    $open[] = $router;
    fwrite($router, $replies);
    stream_set_timeout($client, 1);

    return [new RouterOsClient($client), $router];
}
function sent($router): string
{
    stream_set_blocking($router, false);

    return (string) stream_get_contents($router);
}

// Subdomain
check('tenant from host', Subdomain::fromHost('Gita.example.com:443', 'example.com') === 'gita');
check('root has no tenant', Subdomain::fromHost('example.com', 'example.com') === null);
check('look-alike root', Subdomain::fromHost('gita.evilexample.com', 'example.com') === null);
check('nested label', Subdomain::fromHost('a.gita.example.com', 'example.com') === null);
check('reserved', !Subdomain::isAllowed('admin'));
check('bad characters', !Subdomain::isAllowed("gita\n") && !Subdomain::isAllowed('-gita'));

// Billing
check('february clamp', BillingRules::dueDate('2027-02', 31)->format('Y-m-d') === '2027-02-28');
check('bad period', throws(fn () => BillingRules::dueDate('2027-13', 1), InvalidArgumentException::class));
$dec = new Invoice('2026-12', 50000, day('2026-12-10'));
check('last grace day is not overdue', !BillingRules::hasOverdue([$dec], day('2026-12-13 23:59'), 3));
check('day after grace is overdue', BillingRules::hasOverdue([$dec], day('2026-12-14 00:00'), 3));
$nov = new Invoice('2026-11', 50000, day('2026-11-10'));
$result = BillingRules::allocate([$dec, $nov], 60000);
check('oldest first', $result['invoices'][0]->balance() === 0 && $result['invoices'][1]->balance() === 40000);
check('advance kept as credit', BillingRules::allocate([$dec], 70000)['credit'] === 20000);
check('zero payment rejected', throws(fn () => BillingRules::allocate([$dec], 0), InvalidArgumentException::class));

// Line policy
check('suspend', LinePolicy::change(LineStatus::Active, [$dec], day('2026-12-20'), 3) === LineStatus::Suspended);
check('restore', LinePolicy::change(LineStatus::Suspended, [$dec->withPayment(50000)], day('2026-12-20'), 3) === LineStatus::Active);
check('no change', LinePolicy::change(LineStatus::Active, [$dec], day('2026-12-11'), 3) === null);
check('part payment stays off', LinePolicy::change(LineStatus::Suspended, [$dec->withPayment(100)], day('2026-12-20'), 3) === null);

// Router
check('length encoding', bin2hex(RouterOsClient::encodeLength(0x7F)) === '7f'
    && bin2hex(RouterOsClient::encodeLength(0x80)) === '8080'
    && bin2hex(RouterOsClient::encodeLength(0x4000)) === 'c04000');
check('manual mode', (new ManualDriver())->suspend('rahim') === LineResult::NeedsStaff);

$long = str_repeat('x', 300);
[$client] = fakeRouter(sentence('!re', "=comment={$long}") . sentence('!done'));
check('long word', $client->command(['/x'])[0]['comment'] === $long);

[$client, $router] = fakeRouter(
    sentence('!re', '=.id=*1', '=name=rahim') . sentence('!done')   // secret print
    . sentence('!done')                                              // secret set
    . sentence('!re', '=.id=*9') . sentence('!done')                 // active print
    . sentence('!done')                                              // active remove
);
check('suspend done', (new MikrotikPppoeDriver($client))->suspend('rahim') === LineResult::Done);
$wire = sent($router);
check('disables secret', str_contains($wire, '=disabled=yes') && str_contains($wire, '=.id=*1'));
check('ends session', str_contains($wire, '/ppp/active/remove') && str_contains($wire, '=.id=*9'));

[$client] = fakeRouter(sentence('!done'));
check('unknown user', throws(fn () => (new MikrotikPppoeDriver($client))->restore('nobody'), RouterException::class));
[$client] = fakeRouter(sentence('!trap', '=message=invalid user name or password') . sentence('!done'));
check('bad login', throws(fn () => $client->login('a', 'b'), RouterException::class));
[$client] = fakeRouter('');
check('silent router', throws(fn () => $client->command(['/x']), RouterException::class));

// Monthly invoices and report
$customers = [
    ['id' => 1, 'price' => 50000, 'billing_day' => 10, 'active' => true],
    ['id' => 2, 'price' => 80000, 'billing_day' => 5, 'active' => true],
    ['id' => 3, 'price' => 50000, 'billing_day' => 5, 'active' => false],
];
$made = App\Domain\Billing\MonthlyInvoices::missing('2026-12', $customers, [2]);
check('no duplicate or inactive invoices', array_keys($made) === [1] && $made[1]->amount === 50000);
$report = App\Domain\Report\IncomeExpense::monthly(
    [['date' => '2026-12-02', 'amount' => 50000], ['date' => '2026-11-30', 'amount' => 10000]],
    [['date' => '2026-12-05', 'amount' => 70000]],
);
check('month order', array_keys($report) === ['2026-11', '2026-12']);
check('loss is negative', $report['2026-12']['profit'] === -20000);

// Line sync, access and plan limit
$off = new App\Domain\Line\LineTask('rahim', LineStatus::Suspended);
$down = new class implements App\Domain\Router\RouterDriver {
    public function suspend(string $u): LineResult { throw new RouterException('offline'); }
    public function restore(string $u): LineResult { throw new RouterException('offline'); }
};
$task = App\Domain\Line\LineSync::run($off, $down);
check('retry later', $task->state->value === 'pending' && $task->attempts === 1 && $task->lastError === 'offline');
for ($i = 0; $i < 10; $i++) {
    $task = App\Domain\Line\LineSync::run($task, $down);
}
check('gives up', $task->state->value === 'failed' && $task->attempts === 5);
check('manual task', App\Domain\Line\LineSync::run($off, new ManualDriver())->state->value === 'needs_staff');

$role = App\Domain\Access\Role::class;
$customer = ['user_id' => 7, 'company_id' => 1, 'zone_id' => 3];
$can = fn (string $r, int $id, ?int $company, ?int $zone) => App\Domain\Access\CustomerAccess::canView(
    ['id' => $id, 'role' => constant("$role::$r"), 'company_id' => $company, 'zone_id' => $zone], $customer);
check('own company admin', $can('IspAdmin', 1, 1, null));
check('other company admin', !$can('IspAdmin', 1, 2, null));
check('collector zone', $can('Collector', 2, 1, 3) && !$can('Collector', 2, 1, 4) && !$can('Collector', 2, 1, null));
check('customer own only', $can('Customer', 7, 1, null) && !$can('Customer', 8, 1, null));
check('super admin', !$can('SuperAdmin', 9, null, null));
check('plan limit', App\Domain\Tenancy\PlanLimit::canAddCustomer(99, 100)
    && !App\Domain\Tenancy\PlanLimit::canAddCustomer(100, 100)
    && App\Domain\Tenancy\PlanLimit::canAddCustomer(5000, null));

echo "{$passed} passed, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);
