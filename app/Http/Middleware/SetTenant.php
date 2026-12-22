<?php

namespace App\Http\Middleware;

use App\Domain\Access\Role;
use App\Domain\Tenancy\Subdomain;
use App\Models\Company;
use App\Support\Tenant;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class SetTenant
{
    public function __construct(private Tenant $tenant) {}

    public function handle(Request $request, Closure $next): Response
    {
        $this->tenant->set(null);

        $hostCompany = null;
        $root = config('tenancy.root_domain');
        if ($root && ($label = Subdomain::fromHost($request->getHost(), $root))) {
            $hostCompany = Company::where('subdomain', $label)->first();
            abort_if($hostCompany === null, 404);
        }
        $request->attributes->set('host_company', $hostCompany);

        $user = $request->user();
        if ($user) {
            $company = $user->company;
            $blocked = ! $user->active
                || ($user->role !== Role::SuperAdmin && $company?->status !== 'active')
                || ($hostCompany && $hostCompany->id !== $company?->id);

            if ($blocked) {
                Auth::guard('web')->logout();
                $request->session()->invalidate();

                return redirect()->route('login')->with('error', 'এই অ্যাকাউন্টে এখন প্রবেশ করা যাচ্ছে না।');
            }
            $this->tenant->set($company);
        }

        return $next($request);
    }
}
