<?php
declare(strict_types=1);

namespace App\Domain\Line;

enum TaskState: string
{
    case Pending = 'pending';       // will be tried (again)
    case NeedsStaff = 'needs_staff'; // manual mode
    case Done = 'done';
    case Failed = 'failed';         // show an alert; staff handle it
}
