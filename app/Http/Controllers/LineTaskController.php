<?php

namespace App\Http\Controllers;

use App\Domain\Access\Role;
use App\Jobs\ProcessLineTask;
use App\Models\LineTask;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Builder;
use Inertia\Inertia;
use Inertia\Response;

/** Used by the ISP admin and, limited to their zone, by collectors. */
class LineTaskController extends Controller
{
    private function visible(Request $request): Builder
    {
        $user = $request->user();

        return LineTask::where('state', '!=', 'done')
            ->when($user->role === Role::Collector, fn ($q) => $q->whereHas('customer', fn ($c) => $c->where('zone_id', $user->zone_id ?? 0)));
    }

    public function index(Request $request): Response
    {
        return Inertia::render('tasks', [
            'base' => $request->user()->role === Role::Collector ? '/collect/tasks' : '/admin/tasks',
            'tasks' => $this->visible($request)->with('customer.router')->latest('id')->paginate(25)->through(fn ($t) => [
                'id' => $t->id, 'customer' => $t->customer->name, 'phone' => $t->customer->phone,
                'router' => $t->customer->router?->name, 'username' => $t->customer->pppoe_username,
                'target' => $t->target, 'state' => $t->state, 'attempts' => $t->attempts, 'error' => $t->last_error,
            ]),
        ]);
    }

    public function done(Request $request, int $id): RedirectResponse
    {
        $this->visible($request)->findOrFail($id)->update(['state' => 'done', 'done_by' => $request->user()->id, 'done_at' => now()]);

        return back()->with('success', 'সম্পন্ন হিসেবে রাখা হয়েছে।');
    }

    public function retry(Request $request, int $id): RedirectResponse
    {
        $task = $this->visible($request)->findOrFail($id);
        $task->update(['state' => 'pending', 'attempts' => 0, 'last_error' => null]);
        ProcessLineTask::dispatch($task->id, $task->company_id);

        return back()->with('success', 'আবার চেষ্টা করা হচ্ছে।');
    }
}
