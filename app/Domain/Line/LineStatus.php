<?php
declare(strict_types=1);

namespace App\Domain\Line;

enum LineStatus: string
{
    case Active = 'active';
    case Suspended = 'suspended';
}
