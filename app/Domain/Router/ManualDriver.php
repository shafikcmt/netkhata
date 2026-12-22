<?php
declare(strict_types=1);

namespace App\Domain\Router;

final class ManualDriver implements RouterDriver
{
    public function suspend(string $username): LineResult
    {
        return LineResult::NeedsStaff;
    }

    public function restore(string $username): LineResult
    {
        return LineResult::NeedsStaff;
    }
}
