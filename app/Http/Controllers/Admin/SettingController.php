<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SmsLog;
use App\Services\BkashGateway;
use App\Support\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SettingController extends Controller
{
    public function edit(Tenant $tenant): Response
    {
        $company = $tenant->company();

        // Saved keys are never sent back to the browser.
        return Inertia::render('admin/settings', [
            'settings' => [
                ...$company->only('name', 'phone', 'address', 'grace_days', 'auto_suspend'),
                'send_money_number' => $company->bkash['send_money_number'] ?? '',
                'sandbox' => $company->bkash['sandbox'] ?? true,
            ],
            'bkashReady' => BkashGateway::configured($company),
            'smsReady' => ! empty($company->sms['url']),
            'smsLogs' => SmsLog::latest('id')->limit(10)->get(['id', 'phone', 'status', 'error', 'created_at']),
        ]);
    }

    public function update(Request $request, Tenant $tenant): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:255'],
            'grace_days' => ['required', 'integer', 'between:0,60'],
            'auto_suspend' => ['required', 'boolean'],
            'send_money_number' => ['nullable', 'regex:/\A01\d{9}\z/'],
            'sandbox' => ['required', 'boolean'],
            'app_key' => ['nullable', 'string', 'max:255'],
            'app_secret' => ['nullable', 'string', 'max:255'],
            'username' => ['nullable', 'string', 'max:255'],
            'password' => ['nullable', 'string', 'max:255'],
            // A public https host name only.
            'sms_url' => ['nullable', 'string', 'max:500', 'regex:#\Ahttps://[a-z0-9-]+(\.[a-z0-9-]+)*\.[a-z]{2,}/\S*\z#i'],
        ]);
        $company = $tenant->company();

        $bkash = $company->bkash ?? [];
        foreach (['app_key', 'app_secret', 'username', 'password'] as $key) {
            if (! empty($data[$key])) {
                $bkash[$key] = $data[$key];
            }
        }
        $bkash['sandbox'] = (bool) $data['sandbox'];
        $bkash['send_money_number'] = $data['send_money_number'] ?? '';

        $company->update([
            ...collect($data)->only('name', 'phone', 'address', 'grace_days', 'auto_suspend')->all(),
            'bkash' => $bkash,
        ] + (empty($data['sms_url']) ? [] : ['sms' => ['url' => $data['sms_url']]]));

        return back()->with('success', 'সেটিংস সংরক্ষণ হয়েছে।');
    }
}
