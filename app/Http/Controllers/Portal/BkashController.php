<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\OnlinePayment;
use App\Services\BkashGateway;
use App\Services\OnlinePayments;
use App\Support\Money;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class BkashController extends Controller
{
    public function start(Request $request, BkashGateway $bkash, Tenant $tenant): Response
    {
        $data = $request->validate(['amount' => Money::RULE]);
        $amount = Money::toPaisa($data['amount']);
        $company = $tenant->company();
        abort_unless(BkashGateway::configured($company), 404);
        if ($amount < 100) {
            return back()->withErrors(['amount' => 'কমপক্ষে ১ টাকা দিন।']);
        }
        $customer = HomeController::customer($request);

        try {
            $payment = $bkash->create($company, $amount, $customer->phone, route('portal.bkash.callback'));
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', 'bKash চালু করা যায়নি। পরে আবার চেষ্টা করুন।');
        }
        OnlinePayment::create(['customer_id' => $customer->id, 'gateway_payment_id' => $payment['paymentID'],
            'amount' => $amount, 'status' => 'started']);

        return Inertia::location($payment['bkashURL']);
    }

    /** The browser's word is not trusted: the result is asked from bKash. */
    public function callback(Request $request, OnlinePayments $payments): Response
    {
        $online = OnlinePayment::where('customer_id', HomeController::customer($request)->id)
            ->where('gateway_payment_id', (string) $request->query('paymentID'))->firstOrFail();

        if ($request->query('status') !== 'success') {
            return to_route('portal.home')->with('error', 'পেমেন্ট সম্পন্ন হয়নি।');
        }
        try {
            $ok = $payments->complete($online);
        } catch (Throwable $e) {
            report($e);
            $ok = false;
        }

        return to_route('portal.home')->with($ok ? 'success' : 'error',
            $ok ? 'পেমেন্ট সফল হয়েছে।' : 'bKash থেকে এখনও নিশ্চিত হওয়া যায়নি। কিছুক্ষণ পর আবার দেখুন।');
    }
}
