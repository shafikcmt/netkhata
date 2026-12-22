<?php

namespace App\Http\Controllers;

use App\Domain\Access\CustomerAccess;
use App\Models\Payment;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ReceiptController extends Controller
{
    public function __invoke(Request $request, Payment $payment): Response
    {
        $customer = $payment->customer;
        abort_unless(CustomerAccess::canView(
            $request->user()->only('id', 'role', 'company_id', 'zone_id'),
            $customer->only('user_id', 'company_id', 'zone_id'),
        ), 403);

        return Inertia::render('receipt', [
            'receipt' => [
                'id' => $payment->id, 'company' => $payment->company->name, 'company_phone' => $payment->company->phone,
                'customer' => $customer->name, 'phone' => $customer->phone, 'amount' => $payment->amount,
                'method' => $payment->method, 'status' => $payment->status, 'trx_id' => $payment->trx_id,
                'date' => $payment->received_at->format('d/m/Y H:i'), 'due' => $customer->due(),
            ],
        ]);
    }
}
