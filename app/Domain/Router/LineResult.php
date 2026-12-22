<?php
declare(strict_types=1);

namespace App\Domain\Router;

enum LineResult
{
    case Done;          // the router confirmed the change
    case NeedsStaff;    // manual mode: add to the staff task list
}
