<?php

namespace App\Services;

use App\Models\Company;
use App\Support\Money;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/** bKash tokenized checkout (v1.2.0-beta), with each company's own merchant keys. */
class BkashGateway
{
    public static function configured(Company $company): bool
    {
        $c = $company->bkash ?? [];

        return ! empty($c['app_key']) && ! empty($c['app_secret']) && ! empty($c['username']) && ! empty($c['password']);
    }

    /** @return array{paymentID:string, bkashURL:string} */
    public function create(Company $company, int $amount, string $reference, string $callback): array
    {
        $data = $this->client($company)->post('/tokenized/checkout/create', [
            'mode' => '0011',
            'payerReference' => $reference,
            'callbackURL' => $callback,
            'amount' => sprintf('%d.%02d', intdiv($amount, 100), $amount % 100),
            'currency' => 'BDT',
            'intent' => 'sale',
            'merchantInvoiceNumber' => $reference.'-'.now()->format('YmdHis'),
        ])->json();

        if (empty($data['paymentID']) || empty($data['bkashURL'])) {
            throw new RuntimeException($data['statusMessage'] ?? 'bKash did not start the payment.');
        }

        return $data;
    }

    /** The transaction id if bKash says this exact amount was paid, otherwise null. */
    public function confirm(Company $company, string $paymentId, int $amount): ?string
    {
        $client = $this->client($company);
        $data = $client->post('/tokenized/checkout/execute', ['paymentID' => $paymentId])->json();

        // A repeated or timed-out execute: ask for the status instead.
        if (($data['transactionStatus'] ?? null) !== 'Completed') {
            $data = $client->post('/tokenized/checkout/payment/status', ['paymentID' => $paymentId])->json();
        }

        $paid = ($data['transactionStatus'] ?? null) === 'Completed'
            && ! empty($data['trxID'])
            && preg_match('/\A\d+(\.\d+)?\z/', (string) ($data['amount'] ?? '')) === 1
            && Money::toPaisa($data['amount']) === $amount;

        return $paid ? $data['trxID'] : null;
    }

    private function client(Company $company): PendingRequest
    {
        $c = $company->bkash;
        $base = ($c['sandbox'] ?? true)
            ? 'https://tokenized.sandbox.bka.sh/v1.2.0-beta'
            : 'https://tokenized.pay.bka.sh/v1.2.0-beta';

        $token = Cache::remember('bkash:'.$company->id.':'.md5(json_encode($c)), 3000, function () use ($base, $c) {
            $token = Http::timeout(30)->acceptJson()
                ->withHeaders(['username' => $c['username'], 'password' => $c['password']])
                ->post("$base/tokenized/checkout/token/grant", ['app_key' => $c['app_key'], 'app_secret' => $c['app_secret']])
                ->json('id_token');

            return $token ?: throw new RuntimeException('bKash rejected the merchant keys.');
        });

        return Http::baseUrl($base)->timeout(30)->acceptJson()
            ->withHeaders(['Authorization' => $token, 'X-APP-Key' => $c['app_key']]);
    }
}
