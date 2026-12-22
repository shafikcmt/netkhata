<?php

namespace App\Http\Controllers\Collect;

use App\Domain\Access\CustomerAccess;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Payment;
use App\Services\BillingService;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $search = (string) $request->query('search');

        return Inertia::render('collect/home', [
            'search' => $search,
            'today' => (int) Payment::where('collected_by', $user->id)->where('status', 'verified')->whereDate('received_at', today())->sum('amount'),
            'customers' => Customer::where('zone_id', $user->zone_id ?? 0)
                ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', "%$search%")->orWhere('phone', 'like', "%$search%")),
                    fn ($q) => $q->whereHas('invoices', fn ($i) => $i->whereColumn('paid', '<', 'amount')))
                ->orderBy('name')->paginate(25)->withQueryString()->through(fn ($c) => [
                    'id' => $c->id, 'name' => $c->name, 'phone' => $c->phone, 'address' => $c->address,
                    'due' => $c->due(), 'line_status' => $c->line_status,
                ]),
        ]);
    }

    public function collect(Request $request, Customer $customer, BillingService $billing): RedirectResponse
    {
        $user = $request->user();
        abort_unless(CustomerAccess::canView(
            $user->only('id', 'role', 'company_id', 'zone_id'),
            $customer->only('user_id', 'company_id', 'zone_id'),
        ), 403);

        $data = $request->validate(['amount' => Money::RULE]);
        $amount = Money::toPaisa($data['amount']);
        if ($amount < 1) {
            return back()->withErrors(['amount' => 'টাকার পরিমাণ দিন।']);
        }
        $payment = $billing->pay($customer, ['amount' => $amount, 'method' => 'cash', 'collected_by' => $user->id]);

        return to_route('receipt', $payment->id)->with('success', 'পেমেন্ট নেওয়া হয়েছে।');
    }
}
