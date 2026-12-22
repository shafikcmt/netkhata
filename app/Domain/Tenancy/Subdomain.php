<?php
declare(strict_types=1);

namespace App\Domain\Tenancy;

final class Subdomain
{
    public const RESERVED = ['www', 'admin', 'api', 'mail', 'app', 'ftp', 'smtp', 'ns1', 'ns2', 'support', 'billing', 'static', 'test'];

    /** A single DNS label, 3-30 characters, not reserved. */
    public static function isAllowed(string $name): bool
    {
        return preg_match('/\A[a-z0-9](?:[a-z0-9-]{1,28})[a-z0-9]\z/', $name) === 1
            && !in_array($name, self::RESERVED, true);
    }

    /** "gita.example.com" gives "gita"; the root domain, other hosts and reserved names give null. */
    public static function fromHost(string $host, string $rootDomain): ?string
    {
        $host = strtolower(rtrim(explode(':', $host)[0], '.'));
        $suffix = '.' . strtolower($rootDomain);
        if (!str_ends_with($host, $suffix)) {
            return null;
        }
        $label = substr($host, 0, -strlen($suffix));

        return self::isAllowed($label) ? $label : null;
    }
}
