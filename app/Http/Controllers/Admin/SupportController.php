<?php

namespace App\Http\Controllers\Admin;

use App\Enums\SupportCaseStatus;
use App\Enums\SupportCaseType;
use App\Enums\SupportResolution;
use App\Http\Controllers\Controller;
use App\Models\SupportCase;
use App\Models\User;
use App\Services\Support\SupportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Enum;
use Inertia\Inertia;
use Inertia\Response;

class SupportController extends Controller
{
    public function __construct(private readonly SupportService $support) {}

    public function index(Request $request): Response
    {
        $this->authorize('support.manage');

        return Inertia::render('admin/support/index', [
            'cases' => SupportCase::query()->with(['user:id,name,email', 'assignee:id,name', 'order:id,reference'])->withCount('messages')
                ->when($request->input('status', 'OPEN_ALL'), function ($q, $s) {
                    $s === 'OPEN_ALL'
                        ? $q->whereIn('status', [SupportCaseStatus::OPEN, SupportCaseStatus::IN_PROGRESS, SupportCaseStatus::AWAITING_CUSTOMER])
                        : ($s === 'ALL' ? $q : $q->where('status', $s));
                })
                ->when($request->input('type'), fn ($q, $t) => $q->where('type', $t))
                ->latest('updated_at')->paginate(25)->withQueryString()
                ->through(fn (SupportCase $c) => [
                    'id' => $c->id, 'reference' => $c->reference, 'type' => $c->type->value, 'status' => $c->status->value,
                    'subject' => $c->subject, 'customer' => $c->user->name, 'order' => $c->order?->reference,
                    'assignee' => $c->assignee?->name, 'messages' => $c->messages_count, 'updated' => $c->updated_at->diffForHumans(),
                ]),
            'filters' => ['status' => $request->input('status', 'OPEN_ALL'), 'type' => $request->input('type')],
            'statuses' => SupportCaseStatus::options(),
            'types' => SupportCaseType::options(),
        ]);
    }

    public function show(SupportCase $case): Response
    {
        $this->authorize('support.manage');
        $case->load(['user:id,name,email,phone', 'order:id,reference,status,delivered_at', 'orderItem', 'messages.author:id,name']);

        return Inertia::render('admin/support/show', [
            'case' => [
                'id' => $case->id, 'reference' => $case->reference, 'type' => $case->type->value, 'status' => $case->status->value,
                'resolution' => $case->resolution?->value, 'assigned_to' => $case->assigned_to, 'subject' => $case->subject,
                'customer' => $case->user->only(['id', 'name', 'email', 'phone']),
                'order' => $case->order ? ['id' => $case->order->id, 'reference' => $case->order->reference, 'delivered_at' => $case->order->delivered_at?->toFormattedDateString()] : null,
                'item' => $case->orderItem ? "{$case->orderItem->quantity}× {$case->orderItem->name} ({$case->orderItem->sku})" : null,
                'messages' => $case->messages->map(fn ($m) => ['id' => $m->id, 'body' => $m->body, 'from_staff' => $m->from_staff, 'author' => $m->author?->name, 'at' => $m->created_at->toDayDateTimeString()]),
                'created_at' => $case->created_at->toDayDateTimeString(),
            ],
            'statuses' => SupportCaseStatus::options(),
            'resolutions' => SupportResolution::options(),
            'staff' => User::query()->where('is_staff', true)->where('is_active', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function reply(Request $request, SupportCase $case): RedirectResponse
    {
        $this->authorize('support.manage');
        $this->support->reply($case, $request->user(), $request->validate(['body' => ['required', 'string', 'max:5000']])['body']);

        return back()->with('success', 'Reply sent.');
    }

    public function update(Request $request, SupportCase $case): RedirectResponse
    {
        $this->authorize('support.manage');
        $data = $request->validate([
            'status' => ['nullable', new Enum(SupportCaseStatus::class)],
            'resolution' => ['nullable', new Enum(SupportResolution::class)],
            'assigned_to' => ['nullable', 'uuid', 'exists:users,id'],
        ]);
        $this->support->update($case, $data, $request->user());

        return back()->with('success', 'Case updated.');
    }
}
