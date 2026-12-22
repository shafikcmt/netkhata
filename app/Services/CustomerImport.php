<?php

namespace App\Services;

use App\Domain\Access\Role;
use App\Domain\Tenancy\PlanLimit;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Package;
use App\Models\Router;
use App\Models\User;
use App\Models\Zone;
use App\Support\Money;
use App\Support\Tenant;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Brings an ISP's existing customers in from a CSV file. Either every row goes in or none. */
class CustomerImport
{
    public const COLUMNS = ['name', 'phone', 'package', 'zone', 'router', 'pppoe_username', 'billing_day', 'address', 'previous_due', 'password'];

    public const MAX_ROWS = 500;

    public function __construct(private Tenant $tenant, private BillingService $billing) {}

    /** Returns how many customers were added. */
    public function run(string $csv, bool $billNow): int
    {
        $rows = $this->read($csv);
        $packages = Package::pluck('id', 'name');
        $routers = Router::pluck('id', 'name');
        $phones = Customer::pluck('phone')->merge(User::where('company_id', $this->tenant->id())->pluck('phone'))->filter()->flip();
        $usernames = Customer::whereNotNull('pppoe_username')->get(['router_id', 'pppoe_username'])
            ->mapWithKeys(fn ($c) => ["{$c->router_id}|{$c->pppoe_username}" => true])->all();

        $errors = [];
        $clean = [];
        foreach ($rows as $line => $row) {
            $phone = preg_replace('/[\s-]/', '', $row['phone']);
            // Excel drops the leading zero of a phone number.
            if (preg_match('/\A1\d{9}\z/', $phone)) {
                $phone = "0$phone";
            }
            $router = $row['router'] === '' ? null : ($routers[$row['router']] ?? false);
            $day = $row['billing_day'] === '' ? '10' : $row['billing_day'];
            $key = "{$router}|{$row['pppoe_username']}";

            $wrong = match (true) {
                $row['name'] === '' || mb_strlen($row['name']) > 100 => 'নাম নেই বা অনেক বড়',
                ! preg_match('/\A01\d{9}\z/', $phone) => 'মোবাইল নম্বর ঠিক নয়',
                isset($phones[$phone]) => "নম্বর {$phone} আগেই আছে",
                ! isset($packages[$row['package']]) => "প্যাকেজ \"{$row['package']}\" নেই (আগে প্যাকেজ বানান)",
                $router === false => "রাউটার \"{$row['router']}\" নেই",
                ! ctype_digit($day) || $day < 1 || $day > 31 => 'billing_day ১ থেকে ৩১ হতে হবে',
                $row['previous_due'] !== '' && ! preg_match('/\A\d{1,8}(\.\d{1,2})?\z/', $row['previous_due']) => 'previous_due শুধু সংখ্যা হবে',
                $row['password'] !== '' && strlen($row['password']) < 8 => 'password কমপক্ষে ৮ অক্ষর',
                mb_strlen($row['zone']) > 100 || mb_strlen($row['address']) > 255 || mb_strlen($row['pppoe_username']) > 100 => 'লেখা অনেক বড়',
                (bool) preg_match('/[\x00-\x1F]/', $row['pppoe_username']) => 'PPPoE ইউজারনেম ঠিক নয়',
                $row['pppoe_username'] !== '' && $router !== null && isset($usernames[$key]) => 'এই রাউটারে PPPoE ইউজারনেমটি আগেই আছে',
                default => null,
            };

            if ($wrong !== null) {
                $errors[] = "লাইন {$line}: {$wrong}";

                continue;
            }
            $phones[$phone] = true;
            $usernames[$key] = true;
            $clean[] = ['phone' => $phone, 'billing_day' => (int) $day, 'router_id' => $router, 'package_id' => $packages[$row['package']]] + $row;
        }

        $limit = $this->tenant->company()->plan?->max_customers;
        $have = Customer::where('active', true)->count();
        if ($clean !== [] && ! PlanLimit::canAddCustomer($have + count($clean) - 1, $limit)) {
            $errors[] = "আপনার প্ল্যানে সর্বোচ্চ {$limit} জন; এখন আছে {$have} জন।";
        }
        if ($errors !== []) {
            $more = count($errors) > 20 ? "\n… আরও ".(count($errors) - 20).'টি' : '';
            $this->fail(implode("\n", array_slice($errors, 0, 20)).$more);
        }

        DB::transaction(function () use ($clean, $billNow) {
            foreach ($clean as $row) {
                $this->add($row, $billNow);
            }
        });

        return count($clean);
    }

    private function add(array $row, bool $billNow): void
    {
        $customer = Customer::create([
            'name' => $row['name'], 'phone' => $row['phone'], 'package_id' => $row['package_id'],
            'zone_id' => $row['zone'] === '' ? null : Zone::firstOrCreate(['name' => $row['zone']])->id,
            'router_id' => $row['router_id'], 'pppoe_username' => $row['pppoe_username'] ?: null,
            'billing_day' => $row['billing_day'], 'address' => $row['address'] ?: null,
        ]);

        if ($row['password'] !== '') {
            $user = User::create([
                'company_id' => $customer->company_id, 'role' => Role::Customer, 'name' => $customer->name,
                'phone' => $customer->phone, 'password' => $row['password'], 'active' => true,
            ]);
            $customer->update(['user_id' => $user->id]);
        }

        $due = $row['previous_due'] === '' ? 0 : Money::toPaisa($row['previous_due']);
        if ($due > 0) {
            // Old dues sit in last month; the grace days start from today.
            Invoice::create(['customer_id' => $customer->id, 'period' => now()->subMonthNoOverflow()->format('Y-m'),
                'amount' => $due, 'due_date' => now()->format('Y-m-d')]);
        }
        if ($billNow) {
            $this->billing->generate(now()->format('Y-m'), $customer);
        }
    }

    /** @return array<int, array<string, string>> keyed by line number in the file */
    private function read(string $csv): array
    {
        $csv = preg_replace('/\A\xEF\xBB\xBF/', '', $csv);
        if (! mb_check_encoding($csv, 'UTF-8')) {
            $this->fail('ফাইলটি "CSV UTF-8" হিসেবে সেভ করে আবার দিন।');
        }

        $file = fopen('php://temp', 'r+');
        fwrite($file, $csv);
        rewind($file);

        $header = array_map(fn ($h) => strtolower(trim((string) $h)), fgetcsv($file, escape: '') ?: []);
        if (array_diff(['name', 'phone', 'package'], $header) !== []) {
            $this->fail('প্রথম লাইনে অন্তত name, phone, package কলাম থাকতে হবে। নমুনা ফাইলটি দেখুন।');
        }

        $rows = [];
        for ($line = 2; ($values = fgetcsv($file, escape: '')) !== false; $line++) {
            if (trim(implode('', array_map('strval', $values))) === '') {
                continue;
            }
            $row = [];
            foreach (self::COLUMNS as $column) {
                $at = array_search($column, $header, true);
                $row[$column] = $at === false ? '' : trim((string) ($values[$at] ?? ''));
            }
            $rows[$line] = $row;
            if (count($rows) > self::MAX_ROWS) {
                $this->fail('একবারে সর্বোচ্চ '.self::MAX_ROWS.' জন। ফাইল ভাগ করে দিন।');
            }
        }
        fclose($file);
        if ($rows === []) {
            $this->fail('ফাইলে কোনো কাস্টমার নেই।');
        }

        return $rows;
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['file' => $message]);
    }
}
