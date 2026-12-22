<?php
declare(strict_types=1);

namespace App\Domain\Router;

interface RouterDriver
{
    /** Both calls must be safe to repeat. They throw RouterException on failure. */
    public function suspend(string $username): LineResult;

    public function restore(string $username): LineResult;
}
