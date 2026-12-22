<?php

namespace App\Http\Controllers;

use App\Domain\Access\Role;
use App\Models\Complaint;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ComplaintController extends Controller
{
    private function visible(Request $request): Builder
    {
        $user = $request->user();

        return Complaint::query()
            ->when($user->role === Role::Collector, fn ($q) => $q->whereHas('customer', fn ($c) => $c->where('zone_id', $user->zone_id ?? 0)));
    }

    public function index(Request $request): Response
    {
        return Inertia::render('complaints', [
            'base' => $request->user()->role === Role::Collector ? '/collect/complaints' : '/admin/complaints',
            'complaints' => $this->visible($request)->with('customer:id,name,phone', 'package:id,name')
                ->orderByRaw("status = 'resolved'")->latest('id')->paginate(25)->through(fn ($c) => [
                    'id' => $c->id, 'customer' => $c->customer->name, 'phone' => $c->customer->phone, 'type' => $c->type,
                    'package' => $c->package?->name, 'message' => $c->message, 'status' => $c->status, 'reply' => $c->reply,
                    'date' => $c->created_at->format('d/m/Y'),
                ]),
        ]);
    }

    public function resolve(Request $request, int $id): RedirectResponse
    {
        $data = $request->validate(['reply' => ['nullable', 'string', 'max:1000'], 'apply' => ['boolean']]);
        $complaint = $this->visible($request)->with('customer')->findOrFail($id);

        // Only the admin may change what a customer pays.
        if (($data['apply'] ?? false) && $complaint->package_id && $request->user()->role === Role::IspAdmin) {
            $complaint->customer->update(['package_id' => $complaint->package_id]);
        }
        $complaint->update(['status' => 'resolved', 'reply' => $data['reply'] ?? null]);

        return back()->with('success', 'সমাধান হিসেবে রাখা হয়েছে।');
    }
}
