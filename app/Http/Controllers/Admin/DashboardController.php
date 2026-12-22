<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Complaint;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\LineTask;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        $month = [now()->startOfMonth(), now()->endOfMonth()];
        $income = (int) Payment::where('status', 'verified')->whereBetween('received_at', $month)->sum('amount');
        $expense = (int) Expense::whereDate('spent_on', '>=', $month[0])->whereDate('spent_on', '<=', $month[1])->sum('amount');

        return Inertia::render('admin/dashboard', [
            'stats' => [
                'customers' => Customer::where('active', true)->count(),
                'suspended' => Customer::where('line_status', 'suspended')->count(),
                'due' => (int) Invoice::sum(DB::raw('amount - paid')),
                'income' => $income,
                'expense' => $expense,
                'pendingPayments' => Payment::where('status', 'pending')->count(),
                'lineTasks' => LineTask::where('state', '!=', 'done')->count(),
                'complaints' => Complaint::where('status', 'open')->count(),
            ],
            'recent' => Payment::with('customer:id,name')->where('status', 'verified')->latest('received_at')->limit(8)->get()
                ->map(fn ($p) => ['id' => $p->id, 'customer' => $p->customer->name, 'amount' => $p->amount,
                    'method' => $p->method, 'received_at' => $p->received_at->format('d/m/Y H:i')]),
        ]);
    }
}
