<?php

namespace App\Jobs;

use App\Domain\Line\LineStatus;
use App\Domain\Line\LineSync;
use App\Domain\Line\LineTask as TaskValue;
use App\Domain\Line\TaskState;
use App\Models\Company;
use App\Models\LineTask;
use App\Services\RouterFactory;
use App\Support\Tenant;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;

class ProcessLineTask implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $taskId, public int $companyId) {}

    public function handle(Tenant $tenant, RouterFactory $routers): void
    {
        $tenant->run(Company::findOrFail($this->companyId), function () use ($routers) {
            $task = LineTask::with('customer.router')->find($this->taskId);
            if ($task === null || $task->state !== 'pending') {
                return; // replaced by a newer change
            }

            // One router change per customer at a time.
            Cache::lock("line:{$task->customer_id}", 60)->get(function () use ($task, $routers) {
                $result = LineSync::run(
                    new TaskValue((string) $task->customer->pppoe_username, LineStatus::from($task->target),
                        TaskState::Pending, $task->attempts),
                    $routers->for($task->customer),
                );
                LineTask::whereKey($task->id)->update([
                    'state' => $result->state->value,
                    'attempts' => $result->attempts,
                    'last_error' => $result->lastError ? mb_substr($result->lastError, 0, 250) : null,
                    'done_at' => $result->state === TaskState::Done ? now() : null,
                ]);
            });
        });
    }
}
