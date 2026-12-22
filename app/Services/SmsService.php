<?php

namespace App\Services;

use App\Models\SmsLog;
use App\Support\Tenant;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Works with the common Bangladeshi "HTTP GET" SMS APIs: the company saves a URL
 * holding {to} and {message}. Without a URL the message is only logged.
 */
class SmsService
{
    public function __construct(private Tenant $tenant) {}

    public function send(string $phone, string $message): void
    {
        $url = $this->tenant->company()->sms['url'] ?? null;
        $status = 'logged';
        $error = null;

        if ($url) {
            try {
                $response = Http::timeout(10)->get(strtr($url, ['{to}' => urlencode($phone), '{message}' => urlencode($message)]));
                $status = $response->successful() ? 'sent' : 'failed';
                $error = $response->successful() ? null : 'HTTP '.$response->status();
            } catch (Throwable) {
                // The exception text can contain the URL with the API key, so it is not stored.
                [$status, $error] = ['failed', 'connection error'];
            }
        }

        SmsLog::create(compact('phone', 'message', 'status', 'error'));
    }
}
