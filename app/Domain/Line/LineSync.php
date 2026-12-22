<?php
declare(strict_types=1);

namespace App\Domain\Line;

use App\Domain\Router\LineResult;
use App\Domain\Router\RouterDriver;
use App\Domain\Router\RouterException;

final class LineSync
{
    public const MAX_ATTEMPTS = 5;

    public static function run(LineTask $task, RouterDriver $driver): LineTask
    {
        if ($task->state !== TaskState::Pending) {
            return $task;
        }
        $attempts = $task->attempts + 1;
        try {
            $result = $task->target === LineStatus::Suspended
                ? $driver->suspend($task->username)
                : $driver->restore($task->username);
        } catch (RouterException $e) {
            $state = $attempts >= self::MAX_ATTEMPTS ? TaskState::Failed : TaskState::Pending;

            return new LineTask($task->username, $task->target, $state, $attempts, $e->getMessage());
        }
        $state = $result === LineResult::Done ? TaskState::Done : TaskState::NeedsStaff;

        return new LineTask($task->username, $task->target, $state, $attempts);
    }
}
