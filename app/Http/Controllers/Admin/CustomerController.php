<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CustomerController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('customers.view');

        return Inertia::render('admin/customers/index', [
            'customers' => User::query()->where('is_staff', false)->withCount('orders')
                ->when($request->string('q')->toString(), fn ($q, $t) => $q->where(fn ($w) => $w->where('name', 'like', "%{$t}%")->orWhere('email', 'like', "%{$t}%")->orWhere('phone', 'like', "%{$t}%")))
                ->latest()->paginate(25)->withQueryString()
                ->through(fn (User $u) => [
                    ...$u->only(['id', 'name', 'email', 'phone', 'is_active', 'orders_count']),
                    'joined' => $u->created_at->toFormattedDateString(),
                    'last_login' => $u->last_login_at?->diffForHumans(),
                ]),
            'filters' => $request->only('q'),
        ]);
    }

    public function show(User $customer): Response
    {
        $this->authorize('customers.view');
        abort_if($customer->is_staff, 404);
        $customer->load(['addresses', 'profile', 'orders' => fn ($q) => $q->latest()->limit(20), 'rfqs' => fn ($q) => $q->latest()->limit(10), 'supportCases' => fn ($q) => $q->latest()->limit(10)]);

        return Inertia::render('admin/customers/show', [
            'customer' => [
                ...$customer->only(['id', 'name', 'email', 'phone', 'is_active']),
                'joined' => $customer->created_at->toDayDateTimeString(),
                'company' => $customer->profile?->company_name,
                'addresses' => $customer->addresses->map(fn ($a) => "{$a->recipient_name}, {$a->line1}, {$a->city}, {$a->state}"),
                'orders' => $customer->orders->map(fn ($o) => ['id' => $o->id, 'reference' => $o->reference, 'status' => $o->status->value, 'payment_status' => $o->payment_status->value, 'total' => $o->total, 'at' => $o->created_at->toFormattedDateString()]),
                'rfqs' => $customer->rfqs->map(fn ($r) => ['reference' => $r->reference, 'status' => $r->status->value]),
                'cases' => $customer->supportCases->map(fn ($c) => ['id' => $c->id, 'reference' => $c->reference, 'subject' => $c->subject, 'status' => $c->status->value]),
            ],
            'canManage' => request()->user()->can('users.manage') || request()->user()->can('support.manage'),
        ]);
    }

    public function toggle(User $customer, AuditLogger $audit): RedirectResponse
    {
        abort_unless(request()->user()->can('users.manage') || request()->user()->can('support.manage'), 403);
        abort_if($customer->is_staff, 404);

        $customer->forceFill(['is_active' => ! $customer->is_active])->save();
        if (! $customer->is_active) {
            $customer->tokens()->delete(); // sign out of mobile apps
        }
        $audit->log($customer->is_active ? 'customer.activated' : 'customer.deactivated', $customer);

        return back()->with('success', $customer->is_active ? 'Account re-activated.' : 'Account deactivated and signed out.');
    }
}
