<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Complaint;
use App\Models\Customer;
use App\Models\Package;
use App\Models\Payment;
use App\Services\BillingService;
use App\Services\BkashGateway;
use App\Support\Money;
use App\Support\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public static function customer(Request $request): Customer
    {
        return Customer::where('user_id', $request->user()->id)->firstOrFail();
    }

    public function index(Request $request, Tenant $tenant): Response
    {
        $customer = self::customer($request)->load('package');
        $company = $tenant->company();

        return Inertia::render('portal/home', [
            'account' => [
                'name' => $customer->name, 'package' => $customer->package->name, 'price' => $customer->package->price,
                'speed' => $customer->package->speed_mbps, 'line_status' => $customer->line_status,
                'due' => $customer->due(), 'credit' => max(0, $customer->credit()),
                'due_date' => $customer->invoices()->whereColumn('paid', '<', 'amount')->orderBy('period')->first()?->due_date->format('d/m/Y'),
            ],
            'bkashReady' => BkashGateway::configured($company),
            'sendMoneyNumber' => $company->bkash['send_money_number'] ?? null,
            'invoices' => $customer->invoices()->orderByDesc('period')->limit(12)->get(['id', 'period', 'amount', 'paid', 'due_date']),
            'payments' => $customer->payments()->latest('id')->limit(12)->get(['id', 'amount', 'method', 'status', 'trx_id', 'received_at']),
            'packages' => Package::orderBy('price')->get(['id', 'name', 'price']),
            'complaints' => Complaint::where('customer_id', $customer->id)->latest('id')->limit(10)->get(['id', 'type', 'message', 'status', 'reply']),
        ]);
    }

    /** "I sent the money": waits until the ISP checks the transaction id. */
    public function report(Request $request, BillingService $billing, Tenant $tenant): RedirectResponse
    {
        $data = $request->validate([
            'amount' => Money::RULE,
            'trx_id' => ['required', 'alpha_num', 'max:50',
                Rule::unique('payments')->where('company_id', $tenant->id())->where('method', 'send_money')],
        ]);
        $customer = self::customer($request);
        $amount = Money::toPaisa($data['amount']);

        if ($amount < 1 || Payment::where('customer_id', $customer->id)->where('status', 'pending')->count() >= 3) {
            return back()->with('error', 'আগের অনুরোধগুলো যাচাই হওয়া পর্যন্ত অপেক্ষা করুন।');
        }
        $billing->pay($customer, ['amount' => $amount, 'method' => 'send_money', 'status' => 'pending', 'trx_id' => strtoupper($data['trx_id'])]);

        return back()->with('success', 'জমা হয়েছে। যাচাই হলে বিলে যোগ হবে।');
    }

    public function complain(Request $request, Tenant $tenant): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(['complaint', 'package_change'])],
            'package_id' => ['nullable', 'required_if:type,package_change', Rule::exists('packages', 'id')->where('company_id', $tenant->id())],
            'message' => ['required', 'string', 'max:1000'],
        ]);
        $customer = self::customer($request);
        if (Complaint::where('customer_id', $customer->id)->where('status', 'open')->count() >= 5) {
            return back()->with('error', 'আপনার কয়েকটি অনুরোধ এখনও খোলা আছে।');
        }
        Complaint::create(['customer_id' => $customer->id] + $data);

        return back()->with('success', 'অনুরোধ পাঠানো হয়েছে।');
    }
}
