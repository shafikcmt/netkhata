<?php

namespace Database\Seeders;

use App\Domain\Access\Role;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Package;
use App\Models\Plan;
use App\Models\Router;
use App\Models\User;
use App\Models\Zone;
use App\Services\BillingService;
use App\Support\Tenant;
use Illuminate\Database\Seeder;
use RuntimeException;

/** Demo data for local use only. Every demo password is "password". */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Demo data is not for production. Use: php artisan netkhata:super-admin');
        }

        User::create(['name' => 'সুপার অ্যাডমিন', 'email' => 'super@netkhata.test', 'password' => 'password', 'role' => Role::SuperAdmin]);
        $plan = Plan::create(['name' => 'Starter', 'max_customers' => 200, 'monthly_fee' => 50000]);
        $company = Company::create(['name' => 'গীতা নেট', 'subdomain' => 'gita', 'plan_id' => $plan->id]);
        $user = fn (array $data) => User::create($data + ['company_id' => $company->id, 'password' => 'password']);
        $user(['name' => 'রহিম মালিক', 'phone' => '01700000001', 'role' => Role::IspAdmin]);

        app(Tenant::class)->run($company, function () use ($user) {
            $zones = collect(['উত্তর পাড়া', 'বাজার রোড'])->map(fn ($n) => Zone::create(['name' => $n]));
            $packages = collect([['বেসিক', 10, 50000], ['স্ট্যান্ডার্ড', 20, 80000]])
                ->map(fn ($p) => Package::create(['name' => $p[0], 'speed_mbps' => $p[1], 'price' => $p[2]]));
            $router = Router::create(['name' => 'অফিস রাউটার', 'mode' => 'manual']);
            $user(['name' => 'করিম কালেক্টর', 'phone' => '01700000002', 'role' => Role::Collector, 'zone_id' => $zones[0]->id]);
            $login = $user(['name' => 'সুমন আহমেদ', 'phone' => '01800000001', 'role' => Role::Customer]);

            foreach (['সুমন আহমেদ', 'নাসরিন আক্তার', 'জাহিদ হাসান', 'মিতা রানী', 'তানভীর ইসলাম', 'ফারুক মিয়া'] as $i => $name) {
                Customer::create([
                    'name' => $name, 'phone' => '0180000000'.($i + 1), 'zone_id' => $zones[$i % 2]->id,
                    'package_id' => $packages[$i % 2]->id, 'router_id' => $router->id, 'pppoe_username' => 'user'.($i + 1),
                    'billing_day' => 28, 'user_id' => $i === 0 ? $login->id : null,
                ]);
            }
            $billing = app(BillingService::class);
            $billing->generate(now()->format('Y-m'));
            Customer::orderBy('id')->skip(1)->take(3)->get()
                ->each(fn ($c) => $billing->pay($c, ['amount' => $c->package->price, 'method' => 'cash']));
            Expense::create(['category' => 'ব্যান্ডউইথ', 'amount' => 120000, 'spent_on' => now()->toDateString()]);
        });
    }
}
