<?php

namespace Tests\Feature;

use App\Domain\Access\Role;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\LineTask;
use App\Models\OnlinePayment;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Router;
use App\Models\User;
use App\Models\Zone;
use App\Services\BillingService;
use App\Support\Tenant;
use Illuminate\Support\Facades\Http;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Closure;

/** A company with an admin, a collector in zone A and one customer in zone A with a login. */
function isp(string $code, array $extra = []): object
{
    $company = Company::create(['name' => $code, 'subdomain' => $code] + $extra);
    $user = fn (Role $role, array $data = []) => User::factory()->create(['company_id' => $company->id, 'role' => $role] + $data);

    return app(Tenant::class)->run($company, function () use ($company, $user) {
        $zone = Zone::create(['name' => 'A']);
        $login = $user(Role::Customer);
        $customer = Customer::create([
            'name' => 'Rahim', 'phone' => $login->phone, 'zone_id' => $zone->id, 'user_id' => $login->id,
            'package_id' => Package::create(['name' => 'Basic', 'speed_mbps' => 10, 'price' => 50000])->id,
            'router_id' => Router::create(['name' => 'R', 'mode' => 'manual'])->id,
            'pppoe_username' => 'rahim', 'billing_day' => 10,
        ]);

        return (object) [
            'company' => $company, 'customer' => $customer, 'zone' => $zone, 'login' => $login,
            'admin' => $user(Role::IspAdmin), 'collector' => $user(Role::Collector, ['zone_id' => $zone->id]),
        ];
    });
}

function as_company(object $isp, Closure $work): mixed
{
    return app(Tenant::class)->run($isp->company, $work);
}

class NetKhataTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_login_needs_the_right_company_code(): void
    {
        $isp = isp('gita');
        isp('other');

        $this->post('/login', ['company' => 'other', 'login' => $isp->admin->phone, 'password' => 'password'])->assertSessionHasErrors('login');
        $this->post('/login', ['company' => 'nope', 'login' => $isp->admin->phone, 'password' => 'password'])->assertSessionHasErrors('login');
        $this->assertGuest();
        $this->post('/login', ['company' => 'gita', 'login' => $isp->admin->phone, 'password' => 'password']);
        $this->assertAuthenticatedAs($isp->admin);
    }

    public function test_a_subdomain_only_accepts_its_own_users(): void
    {
        config(['tenancy.root_domain' => 'netkhata.test']);
        $gita = isp('gita');
        $other = isp('other');

        $this->post('http://gita.netkhata.test/login', ['login' => $other->admin->phone, 'password' => 'password'])->assertSessionHasErrors('login');
        $this->actingAs($other->admin)->get('http://gita.netkhata.test/admin')->assertRedirect();
        $this->assertGuest();
        $this->actingAs($gita->admin)->get('http://gita.netkhata.test/admin')->assertOk();
        $this->get('http://missing.netkhata.test/login')->assertNotFound();
    }

    public function test_one_company_cannot_see_or_touch_another_company(): void
    {
        $a = isp('gita');
        $b = isp('other');

        $this->actingAs($a->admin)->get("/admin/customers/{$b->customer->id}")->assertNotFound();
        $this->actingAs($a->admin)->post("/admin/customers/{$b->customer->id}/payments", ['amount' => '10', 'method' => 'cash'])->assertNotFound();
        $this->actingAs($a->admin)->delete('/admin/zones/'.$b->zone->id)->assertNotFound();
        $this->actingAs($a->admin)->post('/admin/customers', [
            'name' => 'X', 'phone' => '01900000000', 'zone_id' => $b->zone->id, 'package_id' => $b->customer->package_id,
            'billing_day' => 5, 'active' => true,
        ])->assertSessionHasErrors(['zone_id', 'package_id']);
    }

    public function test_without_a_current_company_nothing_is_visible(): void
    {
        isp('gita');
        app(Tenant::class)->set(null);
        $this->assertSame(0, Customer::count());
    }

    public function test_each_role_is_kept_to_its_own_panel(): void
    {
        $isp = isp('gita');
        $this->actingAs($isp->collector)->get('/admin')->assertForbidden();
        $this->actingAs($isp->login)->get('/collect')->assertForbidden();
        $this->actingAs($isp->admin)->get('/super')->assertForbidden();
    }

    public function test_every_page_opens(): void
    {
        $isp = isp('gita');
        as_company($isp, fn () => app(BillingService::class)->generate(now()->format('Y-m')));
        $payment = as_company($isp, fn () => app(BillingService::class)->pay($isp->customer, ['amount' => 100, 'method' => 'cash']));
        $super = User::factory()->create(['role' => Role::SuperAdmin, 'company_id' => null]);
        $id = $isp->customer->id;

        foreach ([
            [$super, ['/super', '/super/companies', '/super/plans']],
            [$isp->admin, ['/admin', '/admin/customers?status=due', '/admin/customers/create', "/admin/customers/$id", "/admin/customers/$id/edit",
                '/admin/invoices', '/admin/payments', '/admin/reports', '/admin/settings', '/admin/zones', '/admin/packages',
                '/admin/routers', '/admin/staff', '/admin/expenses', '/admin/tasks', '/admin/complaints', "/receipt/{$payment->id}",
                '/settings/profile', '/settings/password']],
            [$isp->collector, ['/collect', '/collect/tasks', '/collect/complaints']],
            [$isp->login, ['/me', "/receipt/{$payment->id}"]],
        ] as [$user, $urls]) {
            foreach ($urls as $url) {
                $this->actingAs($user)->get($url)->assertOk();
            }
        }
    }

    public function test_overdue_suspends_the_line_and_payment_restores_it(): void
    {
        $isp = isp('gita');
        $this->travelTo('2026-12-01 09:00');
        as_company($isp, fn () => app(BillingService::class)->generate('2026-12'));

        $this->travelTo('2026-12-14 01:00');
        $this->artisan('lines:evaluate')->assertSuccessful();
        as_company($isp, function () use ($isp) {
            $this->assertSame('suspended', $isp->customer->fresh()->line_status);
            $this->assertSame('needs_staff', LineTask::sole()->state);
        });

        $this->actingAs($isp->collector)->post("/collect/customers/{$isp->customer->id}", ['amount' => '500'])->assertRedirect();
        as_company($isp, function () use ($isp) {
            $this->assertSame('active', $isp->customer->fresh()->line_status);
            $this->assertSame(0, $isp->customer->due());
            $this->assertSame('active', LineTask::sole()->target);
        });
    }

    public function test_advance_money_pays_the_next_bill_and_billing_twice_adds_nothing(): void
    {
        $isp = isp('gita');
        as_company($isp, function () use ($isp) {
            $billing = app(BillingService::class);
            $billing->pay($isp->customer, ['amount' => 70000, 'method' => 'cash']);
            $this->assertSame(1, $billing->generate('2026-12'));
            $this->assertSame(0, $billing->generate('2026-12'));
            $this->assertSame(50000, Invoice::sole()->paid);
            $this->assertSame(20000, $isp->customer->credit());
        });
    }

    public function test_a_reported_payment_counts_only_after_approval_once(): void
    {
        $isp = isp('gita');
        as_company($isp, fn () => app(BillingService::class)->generate(now()->format('Y-m')));
        $this->actingAs($isp->login)->post('/me/payments', ['amount' => '500', 'trx_id' => 'abc123'])->assertSessionHasNoErrors();
        $payment = as_company($isp, fn () => Payment::sole());
        $this->assertSame(50000, as_company($isp, fn () => $isp->customer->due()));

        $this->actingAs($isp->admin)->put("/admin/payments/{$payment->id}", ['approve' => true]);
        $this->actingAs($isp->admin)->put("/admin/payments/{$payment->id}", ['approve' => true]);
        $this->assertSame(0, as_company($isp, fn () => $isp->customer->due()));
    }

    public function test_a_collector_cannot_collect_outside_the_zone(): void
    {
        $isp = isp('gita');
        as_company($isp, fn () => $isp->customer->update(['zone_id' => Zone::create(['name' => 'B'])->id]));
        $this->actingAs($isp->collector)->post("/collect/customers/{$isp->customer->id}", ['amount' => '500'])->assertForbidden();
    }

    public function test_bkash_money_is_recorded_only_when_bkash_confirms_the_amount_and_once(): void
    {
        $isp = isp('gita', ['bkash' => ['app_key' => 'k', 'app_secret' => 's', 'username' => 'u', 'password' => 'p', 'sandbox' => true]]);
        as_company($isp, fn () => app(BillingService::class)->generate(now()->format('Y-m')));
        $confirmed = '1.00';
        Http::fake([
            '*/token/grant' => Http::response(['id_token' => 't']),
            '*/create' => Http::response(['paymentID' => 'P1', 'bkashURL' => 'https://pay.example/P1']),
            '*/execute' => function () use (&$confirmed) {
                return Http::response(['transactionStatus' => 'Completed', 'trxID' => 'TRX1', 'amount' => $confirmed]);
            },
        ]);
        $this->actingAs($isp->login)->post('/me/bkash', ['amount' => '500'])->assertRedirect('https://pay.example/P1');

        $this->get('/me/bkash/callback?paymentID=P1&status=success')->assertRedirect('/me'); // wrong amount
        $this->assertSame(0, as_company($isp, fn () => Payment::count()));

        $confirmed = '500.00';
        $this->get('/me/bkash/callback?paymentID=P1&status=success');
        $this->get('/me/bkash/callback?paymentID=P1&status=success');
        as_company($isp, function () use ($isp) {
            $this->assertSame(1, Payment::count());
            $this->assertSame(0, $isp->customer->due());
            $this->assertSame('completed', OnlinePayment::sole()->status);
        });
    }

    public function test_the_plan_limit_stops_new_customers(): void
    {
        $isp = isp('gita');
        $isp->company->update(['plan_id' => \App\Models\Plan::create(['name' => 'one', 'max_customers' => 1, 'monthly_fee' => 1])->id]);
        $this->actingAs($isp->admin)->post('/admin/customers', [
            'name' => 'Second', 'phone' => '01900000000', 'package_id' => $isp->customer->package_id, 'billing_day' => 5, 'active' => true,
        ])->assertSessionHasErrors('name');
    }

    public function test_super_admin_creates_a_company_whose_admin_can_log_in(): void
    {
        $super = User::factory()->create(['role' => Role::SuperAdmin, 'company_id' => null]);
        $this->actingAs($super)->post('/super/companies', [
            'name' => 'New', 'subdomain' => 'newisp', 'admin_name' => 'A', 'admin_phone' => '01911111111', 'admin_password' => 'secret-123',
        ])->assertSessionHasNoErrors();
        $this->post('/logout');
        $this->post('/login', ['company' => 'newisp', 'login' => '01911111111', 'password' => 'secret-123']);
        $this->assertAuthenticated();
    }
}
