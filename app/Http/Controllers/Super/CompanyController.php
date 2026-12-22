<?php

namespace App\Http\Controllers\Super;

use App\Domain\Access\Role;
use App\Domain\Tenancy\Subdomain;
use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\CompanyFee;
use App\Models\Customer;
use App\Models\Plan;
use App\Models\User;
use App\Support\Money;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CompanyController extends Controller
{
    public function dashboard(): Response
    {
        $month = now()->format('Y-m');

        return Inertia::render('super/dashboard', [
            'stats' => [
                'companies' => Company::count(),
                'active' => Company::where('status', 'active')->count(),
                'customers' => Customer::withoutGlobalScope('company')->where('active', true)->count(),
                'fees' => (int) CompanyFee::where('period', $month)->sum('amount'),
            ],
        ]);
    }

    public function index(): Response
    {
        $counts = Customer::withoutGlobalScope('company')->where('active', true)
            ->groupBy('company_id')->pluck(DB::raw('count(*)'), 'company_id');

        return Inertia::render('super/companies', [
            'plans' => Plan::orderBy('monthly_fee')->get(['id', 'name', 'monthly_fee']),
            'companies' => Company::with('plan:id,name,monthly_fee')->latest('id')->paginate(25)->through(fn ($c) => [
                'id' => $c->id, 'name' => $c->name, 'subdomain' => $c->subdomain, 'status' => $c->status,
                'plan_id' => $c->plan_id, 'plan' => $c->plan?->name, 'fee' => $c->plan?->monthly_fee,
                'customers' => (int) ($counts[$c->id] ?? 0),
                'paid' => (int) CompanyFee::where('company_id', $c->id)->where('period', now()->format('Y-m'))->sum('amount'),
            ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'subdomain' => ['required', 'string', 'unique:companies', function (string $a, mixed $v, Closure $fail) {
                if (! Subdomain::isAllowed((string) $v)) {
                    $fail('ছোট হাতের ইংরেজি অক্ষর, সংখ্যা বা - দিয়ে ৩-৩০ অক্ষর দিন (সংরক্ষিত নাম নয়)।');
                }
            }],
            'plan_id' => ['nullable', 'exists:plans,id'],
            'admin_name' => ['required', 'string', 'max:100'],
            'admin_phone' => ['required', 'regex:/\A01\d{9}\z/'],
            'admin_password' => ['required', 'string', 'min:8'],
        ]);

        DB::transaction(function () use ($data) {
            $company = Company::create(collect($data)->only('name', 'subdomain', 'plan_id')->all());
            User::create([
                'company_id' => $company->id, 'role' => Role::IspAdmin, 'name' => $data['admin_name'],
                'phone' => $data['admin_phone'], 'password' => $data['admin_password'],
            ]);
        });

        return back()->with('success', 'কোম্পানি তৈরি হয়েছে।');
    }

    public function update(Request $request, Company $company): RedirectResponse
    {
        $company->update($request->validate([
            'status' => ['required', Rule::in(['active', 'suspended'])],
            'plan_id' => ['nullable', 'exists:plans,id'],
        ]));

        return back()->with('success', 'সংরক্ষণ হয়েছে।');
    }

    public function password(Request $request, Company $company): RedirectResponse
    {
        $data = $request->validate(['password' => ['required', 'string', 'min:8']]);
        $admin = $company->users()->where('role', Role::IspAdmin)->oldest('id')->firstOrFail();
        $admin->update($data);

        return back()->with('success', "অ্যাডমিন {$admin->phone}-এর পাসওয়ার্ড বদলানো হয়েছে।");
    }

    public function fee(Request $request, Company $company): RedirectResponse
    {
        $data = $request->validate([
            'period' => ['required', 'regex:/\A\d{4}-(0[1-9]|1[0-2])\z/'],
            'amount' => Money::RULE,
            'note' => ['nullable', 'string', 'max:255'],
        ]);
        CompanyFee::create(['company_id' => $company->id, 'paid_on' => now(), 'amount' => Money::toPaisa($data['amount'])] + $data);

        return back()->with('success', 'ফি জমা হয়েছে।');
    }
}
