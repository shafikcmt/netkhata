<?php

namespace App\Http\Controllers;

use App\Domain\Tenancy\Subdomain;
use App\Models\Company;
use Illuminate\Http\Request;

/** 200 only for names we serve, so nobody can make the server request certificates for others. */
class TlsCheckController extends Controller
{
    public function __invoke(Request $request)
    {
        $domain = strtolower($request->string('domain')->value());
        $root = strtolower((string) config('tenancy.root_domain'));
        $main = strtolower((string) parse_url(config('app.url'), PHP_URL_HOST));

        $known = $domain !== '' && ($domain === $main || $domain === $root);
        if (! $known && $root !== '' && ($label = Subdomain::fromHost($domain, $root))) {
            $known = Company::where('subdomain', $label)->exists();
        }

        return response('', $known ? 200 : 404);
    }
}
