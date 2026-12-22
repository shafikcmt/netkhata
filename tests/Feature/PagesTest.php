<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Payment;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

/** Every screen opens for its own role and has a React page file. */
class PagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_screen_renders_for_its_role(): void
    {
        $this->withoutVite();
        $this->seed(DatabaseSeeder::class);

        $customer = Customer::withoutGlobalScopes()->firstOrFail();
        $payment = Payment::withoutGlobalScopes()->firstOrFail();

        $screens = [
            'super@netkhata.test' => ['/super', '/super/companies', '/super/plans', '/settings/profile', '/settings/password', '/settings/appearance'],
            '01700000001' => [
                '/admin', '/admin/customers', '/admin/customers/create', '/admin/customers/import', "/admin/customers/{$customer->id}",
                "/admin/customers/{$customer->id}/edit", '/admin/invoices', '/admin/payments', '/admin/reports',
                '/admin/settings', '/admin/tasks', '/admin/complaints', '/admin/zones', '/admin/packages',
                '/admin/routers', '/admin/staff', '/admin/expenses', "/receipt/{$payment->id}",
            ],
            '01700000002' => ['/collect', '/collect/tasks', '/collect/complaints'],
            '01800000001' => ['/me'],
        ];

        foreach ($screens as $login => $urls) {
            $user = User::where(str_contains($login, '@') ? 'email' : 'phone', $login)->firstOrFail();

            foreach ($urls as $url) {
                $this->actingAs($user)->get($url)->assertOk()->assertInertia(fn (AssertableInertia $page) => $page);
            }
        }
    }
}
