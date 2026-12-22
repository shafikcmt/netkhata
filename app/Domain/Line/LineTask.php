<?php
declare(strict_types=1);

namespace App\Domain\Line;

/** One wanted line change. `target` is what the router should end up as. */
final class LineTask
{
    public function __construct(
        public readonly string $username,
        public readonly LineStatus $target,
        public readonly TaskState $state = TaskState::Pending,
        public readonly int $attempts = 0,
        public readonly ?string $lastError = null,
    ) {
    }
}
