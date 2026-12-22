<?php
declare(strict_types=1);

namespace App\Domain\Access;

enum Role: string
{
    case SuperAdmin = 'super_admin';
    case IspAdmin = 'isp_admin';
    case Collector = 'collector';
    case Customer = 'customer';
}
