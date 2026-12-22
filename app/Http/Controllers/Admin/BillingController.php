<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Payment;
use App\Services\BillingService;
use App\Support\Money;
use App\Support\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class BillingController extends Controller
{
    public function invoices(Request $request): Response
    {
        $period = preg_match('/\A\d{4}-(0[1-9]|1[0-2])\z/', (string) $request->query('period'))
            ? $request->query('period') : now()->format('Y-m');

        return Inertia::render('admin/invoices', [
            'period' => $period,
            'totals' => [
                'billed' => (int) Invoice::where('period', $period)->sum('amount'),
                'paid' => (int) Invoice::where('period', $period)->sum('paid'),
            ],
            'invoices' => Invoice::with('customer:id,name,phone')->where('period', $period)->latest('id')
                ->paginate(25)->withQueryString()->through(fn ($i) => [
                    'id' => $i->id, 'customer_id' => $i->customer_id, 'customer' => $i->customer->name,
                    'phone' => $i->customer->phone, 'amount' => $i->amount, 'paid' => $i->paid,
                    'due_date' => $i->due_date->format('d/m/Y'),
                ]),
        ]);
    }

    public function generate(BillingService $billing): RedirectResponse
    {
        $made = $billing->generate(now()->format('Y-m'));

        return back()->with('success', "{$made}টি নতুন বিল তৈরি হয়েছে।");
    }

    public function payments(Request $request): Response
    {
        return Inertia::render('admin/payments', [
            'status' => $request->query('status'),
            'payments' => Payment::with('customer:id,name,phone', 'collector:id,name')
                ->when($request->query('status') === 'pending', fn ($q) => $q->where('status', 'pending'))
                ->latest('id')->paginate(25)->withQueryString()->through(fn ($p) => [
                    'id' => $p->id, 'customer_id' => $p->customer_id, 'customer' => $p->customer->name,
                    'amount' => $p->amount, 'method' => $p->method, 'status' => $p->status, 'trx_id' => $p->trx_id,
                    'collector' => $p->collector?->name, 'received_at' => $p->received_at->format('d/m/Y H:i'),
                ]),
        ]);
    }

    public function store(Request $request, Customer $customer, BillingService $billing, Tenant $tenant): RedirectResponse
    {
        $data = $request->validate([
            'amount' => Money::RULE,
            'method' => ['required', Rule::in(['cash', 'bkash', 'nagad', 'bank'])],
            'trx_id' => ['nullable', 'string', 'max:50', Rule::unique('payments')
                ->where('company_id', $tenant->id())->where('method', $request->input('method'))],
            'note' => ['nullable', 'string', 'max:255'],
        ]);
        $amount = Money::toPaisa($data['amount']);
        if ($amount < 1) {
            return back()->withErrors(['amount' => 'টাকার পরিমাণ দিন।']);
        }

        $payment = $billing->pay($customer, ['amount' => $amount, 'collected_by' => $request->user()->id] + $data);

        return to_route('receipt', $payment->id)->with('success', 'পেমেন্ট নেওয়া হয়েছে।');
    }

    public function void(Request $request, Payment $payment, BillingService $billing): RedirectResponse
    {
        $done = $billing->void($payment, $request->user()->name);

        return back()->with($done ? 'success' : 'error', $done ? 'পেমেন্টটি বাতিল করা হয়েছে।' : 'এই পেমেন্ট বাতিল করা যায় না।');
    }

    public function amount(Request $request, Invoice $invoice, BillingService $billing): RedirectResponse
    {
        $data = $request->validate(['amount' => Money::RULE]);
        $billing->changeAmount($invoice, Money::toPaisa($data['amount']));

        return back()->with('success', 'বিল বদলানো হয়েছে।');
    }

    public function review(Request $request, Payment $payment, BillingService $billing): RedirectResponse
    {
        $data = $request->validate(['approve' => ['required', 'boolean']]);
        $done = $billing->review($payment, (bool) $data['approve']);

        return back()->with($done ? 'success' : 'error', $done ? 'হালনাগাদ হয়েছে।' : 'এটি আগেই দেখা হয়েছে।');
    }
}
