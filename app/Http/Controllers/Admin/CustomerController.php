<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Access\Role;
use App\Domain\Line\LineStatus;
use App\Domain\Tenancy\PlanLimit;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Package;
use App\Models\Router;
use App\Models\User;
use App\Models\Zone;
use App\Services\BillingService;
use App\Services\LineService;
use App\Support\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class CustomerController extends Controller
{
    public function __construct(private Tenant $tenant) {}

    public function index(Request $request): Response
    {
        $filters = $request->only('search', 'zone', 'status');
        $search = $filters['search'] ?? '';

        $customers = Customer::with('zone:id,name', 'package:id,name')
            ->withSum('invoices as billed', 'amount')->withSum('invoices as settled', 'paid')
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', "%$search%")
                ->orWhere('phone', 'like', "%$search%")->orWhere('pppoe_username', 'like', "%$search%")))
            ->when($filters['zone'] ?? null, fn ($q, $zone) => $q->where('zone_id', $zone))
            ->when(($filters['status'] ?? null) === 'due', fn ($q) => $q->whereHas('invoices', fn ($i) => $i->whereColumn('paid', '<', 'amount')))
            ->when(($filters['status'] ?? null) === 'suspended', fn ($q) => $q->where('line_status', 'suspended'))
            ->orderBy('name')->paginate(25)->withQueryString()
            ->through(fn (Customer $c) => [
                'id' => $c->id, 'name' => $c->name, 'phone' => $c->phone,
                'zone' => $c->zone?->name, 'package' => $c->package->name,
                'due' => (int) $c->billed - (int) $c->settled,
                'line_status' => $c->line_status, 'active' => $c->active,
            ]);

        return Inertia::render('admin/customers/index', [
            'customers' => $customers, 'filters' => $filters, 'zones' => Zone::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function create(): Response
    {
        return $this->form(null);
    }

    public function edit(Customer $customer): Response
    {
        return $this->form($customer);
    }

    public function store(Request $request, BillingService $billing): RedirectResponse
    {
        $data = $this->validated($request, null);

        $limit = $this->tenant->company()->plan?->max_customers;
        if (! PlanLimit::canAddCustomer(Customer::where('active', true)->count(), $limit)) {
            throw ValidationException::withMessages(['name' => "আপনার প্ল্যানে সর্বোচ্চ {$limit} জন কাস্টমার রাখা যায়।"]);
        }

        $customer = DB::transaction(function () use ($data) {
            $customer = Customer::create($data);
            $this->saveLogin($customer, $data['password'] ?? null);

            return $customer;
        });

        if ($request->boolean('bill_now')) {
            $billing->generate(now()->format('Y-m'), $customer);
        }

        return to_route('admin.customers.show', $customer)->with('success', 'কাস্টমার যোগ হয়েছে।');
    }

    public function update(Request $request, Customer $customer): RedirectResponse
    {
        $data = $this->validated($request, $customer);

        // Re-activating counts against the plan like adding.
        $limit = $this->tenant->company()->plan?->max_customers;
        if ($data['active'] && ! $customer->active
            && ! PlanLimit::canAddCustomer(Customer::where('active', true)->count(), $limit)) {
            throw ValidationException::withMessages(['active' => "আপনার প্ল্যানে সর্বোচ্চ {$limit} জন কাস্টমার রাখা যায়।"]);
        }

        $changed = DB::transaction(function () use ($customer, $data) {
            $customer->update($data);
            $changed = array_keys($customer->getChanges());
            $this->saveLogin($customer, $data['password'] ?? null);

            return $changed;
        });
        $this->syncLine($customer, $changed, app(LineService::class));

        return to_route('admin.customers.show', $customer)->with('success', 'সংরক্ষণ করা হয়েছে।');
    }

    public function show(Customer $customer): Response
    {
        $customer->load('zone', 'package', 'router');

        return Inertia::render('admin/customers/show', [
            'customer' => [
                'id' => $customer->id, 'name' => $customer->name, 'phone' => $customer->phone, 'address' => $customer->address,
                'zone' => $customer->zone?->name, 'package' => $customer->package->name, 'router' => $customer->router?->name,
                'pppoe_username' => $customer->pppoe_username, 'billing_day' => $customer->billing_day,
                'line_status' => $customer->line_status, 'active' => $customer->active,
                'due' => $customer->due(), 'credit' => max(0, $customer->credit()),
            ],
            'invoices' => $customer->invoices()->orderByDesc('period')->limit(24)->get(['id', 'period', 'amount', 'paid', 'due_date']),
            'payments' => $customer->payments()->latest('id')->limit(24)->get(['id', 'amount', 'method', 'status', 'trx_id', 'received_at']),
        ]);
    }

    public function bill(Customer $customer, BillingService $billing): RedirectResponse
    {
        $made = $billing->generate(now()->format('Y-m'), $customer);

        return back()->with($made ? 'success' : 'error', $made ? 'এ মাসের বিল তৈরি হয়েছে।' : 'এ মাসের বিল আগেই আছে।');
    }

    public function line(Request $request, Customer $customer, LineService $lines): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::enum(LineStatus::class)]]);
        $lines->set($customer, LineStatus::from($data['status']));

        return back()->with('success', 'লাইনের নির্দেশ পাঠানো হয়েছে।');
    }

    /** Keep the router in step with what was just edited. */
    private function syncLine(Customer $customer, array $changed, LineService $lines): void
    {
        if (in_array('active', $changed, true) && ! $customer->active) {
            $lines->set($customer, LineStatus::Suspended);
        } elseif (in_array('active', $changed, true)) {
            $lines->evaluate($customer);
        } elseif ($customer->line_status === 'suspended' && array_intersect(['router_id', 'pppoe_username'], $changed) !== []) {
            $lines->set($customer, LineStatus::Suspended);
        }
    }

    private function form(?Customer $customer): Response
    {
        return Inertia::render('admin/customers/form', [
            'customer' => $customer?->only('id', 'name', 'phone', 'address', 'zone_id', 'package_id', 'router_id',
                'pppoe_username', 'billing_day', 'active'),
            'zones' => Zone::orderBy('name')->get(['id', 'name']),
            'packages' => Package::orderBy('name')->get(['id', 'name', 'price']),
            'routers' => Router::orderBy('name')->get(['id', 'name']),
        ]);
    }

    private function validated(Request $request, ?Customer $customer): array
    {
        $company = $this->tenant->id();
        $own = fn (string $table) => Rule::exists($table, 'id')->where('company_id', $company);

        return $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'regex:/\A01\d{9}\z/',
                Rule::unique('customers')->where('company_id', $company)->ignore($customer),
                Rule::unique('users')->where('company_id', $company)->ignore($customer?->user_id)],
            'address' => ['nullable', 'string', 'max:255'],
            'zone_id' => ['nullable', $own('zones')],
            'package_id' => ['required', $own('packages')],
            'router_id' => ['nullable', $own('routers')],
            'pppoe_username' => ['nullable', 'string', 'max:100', 'regex:/\A[^\x00-\x1F]+\z/',
                Rule::unique('customers')->where('router_id', $request->input('router_id'))->ignore($customer)],
            'billing_day' => ['required', 'integer', 'between:1,31'],
            'active' => ['required', 'boolean'],
            'password' => ['nullable', 'string', 'min:8'],
        ]);
    }

    /** The portal login. Created once a password is set; follows name, phone and active. */
    private function saveLogin(Customer $customer, ?string $password): void
    {
        $user = $customer->user_id ? User::find($customer->user_id) : null;
        if (! $user && ! $password) {
            return;
        }
        $values = ['name' => $customer->name, 'phone' => $customer->phone, 'active' => $customer->active]
            + ($password ? ['password' => $password] : []);

        if ($user) {
            $user->update($values);
        } else {
            $user = User::create($values + ['company_id' => $customer->company_id, 'role' => Role::Customer]);
            $customer->update(['user_id' => $user->id]);
        }
    }
}
