<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\OrderStatus;
use App\Enums\SupportCaseType;
use App\Http\Controllers\Controller;
use App\Http\Resources\SupportCaseResource;
use App\Models\SupportCase;
use App\Services\Support\SupportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Enum;
use Inertia\Inertia;
use Inertia\Response;

class SupportController extends Controller
{
    public function __construct(private readonly SupportService $support) {}

    public static function rules(): array
    {
        return [
            'type' => ['required', new Enum(SupportCaseType::class)],
            'order_id' => ['nullable', 'uuid'],
            'order_item_id' => ['nullable', 'uuid'],
            'subject' => ['required', 'string', 'max:200'],
            'message' => ['required', 'string', 'max:5000'],
        ];
    }

    public function index(Request $request): Response
    {
        return Inertia::render('storefront/support', [
            'cases' => SupportCaseResource::collection($request->user()->supportCases()->with(['order', 'orderItem'])->latest('updated_at')->get()),
            'orders' => $request->user()->orders()->whereNotIn('status', [OrderStatus::PENDING_PAYMENT, OrderStatus::CANCELLED])->with('items')->latest()->limit(30)->get()
                ->map(fn ($o) => [
                    'id' => $o->id, 'reference' => $o->reference, 'delivered' => $o->delivered_at?->toFormattedDateString(),
                    'items' => $o->items->map(fn ($i) => ['id' => $i->id, 'label' => "{$i->quantity}× {$i->name}"]),
                ]),
            'returnWindowDays' => config('nemart.return_window_days'),
            'prefill' => $request->only(['type', 'order_id']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $case = $this->support->open($request->user(), $request->validate(self::rules()));

        return redirect()->route('support.show', $case)->with('success', "Request {$case->reference} submitted.");
    }

    public function show(Request $request, SupportCase $case): Response
    {
        abort_unless($case->user_id === $request->user()->id, 404);

        return Inertia::render('storefront/support-case', ['case' => new SupportCaseResource($case->load(['messages', 'order', 'orderItem']))]);
    }

    public function reply(Request $request, SupportCase $case): RedirectResponse
    {
        abort_unless($case->user_id === $request->user()->id, 404);
        $this->support->reply($case, $request->user(), $request->validate(['body' => ['required', 'string', 'max:5000']])['body']);

        return back();
    }
}
