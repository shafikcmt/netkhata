<?php

namespace App\Services;

use App\Models\OnlinePayment;
use App\Support\Tenant;
use Illuminate\Support\Facades\DB;

class OnlinePayments
{
    public function __construct(private Tenant $tenant, private BkashGateway $bkash, private BillingService $billing) {}

    /** Ask bKash and, if the money arrived, record it exactly once. */
    public function complete(OnlinePayment $online): bool
    {
        if ($online->status === 'completed') {
            return true;
        }
        $trx = $this->bkash->confirm($this->tenant->company(), $online->gateway_payment_id, $online->amount);
        if ($trx === null) {
            return false;
        }

        DB::transaction(function () use ($online, $trx) {
            $locked = OnlinePayment::whereKey($online->id)->lockForUpdate()->first();
            if ($locked->status === 'completed') {
                return;
            }
            $this->billing->pay($locked->customer()->first(), ['amount' => $locked->amount, 'method' => 'bkash_online', 'trx_id' => $trx]);
            $locked->update(['status' => 'completed']);
        });

        return true;
    }
}
