<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\QuotationStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Storefront\ReviewController as WebReviews;
use App\Http\Controllers\Storefront\SupportController as WebSupport;
use App\Http\Resources\OrderResource;
use App\Http\Resources\QuotationResource;
use App\Http\Resources\SupportCaseResource;
use App\Models\Product;
use App\Models\Quotation;
use App\Models\SupportCase;
use App\Services\Quotations\QuotationService;
use App\Services\Reviews\ReviewService;
use App\Services\Support\SupportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** Quotations, support/warranty/returns, reviews and push tokens for the mobile app. */
class CustomerServiceController extends Controller
{
    // ---- Quotations -------------------------------------------------------

    public function quotations(Request $request): AnonymousResourceCollection
    {
        return QuotationResource::collection($this->quotationQuery($request)->with(['rfq', 'items'])->latest('sent_at')->get());
    }

    public function quotation(Request $request, Quotation $quotation): QuotationResource
    {
        abort_unless($this->quotationQuery($request)->whereKey($quotation->id)->exists(), 404);

        return new QuotationResource($quotation->load(['rfq', 'items']));
    }

    public function acceptQuotation(Request $request, Quotation $quotation, QuotationService $service): JsonResponse
    {
        $data = $request->validate(['address_id' => ['required', 'uuid']]);
        $order = $service->accept($quotation, $request->user(), $request->user()->addresses()->findOrFail($data['address_id']));

        return response()->json(['order' => new OrderResource($order->load('items'))], 201);
    }

    public function declineQuotation(Request $request, Quotation $quotation, QuotationService $service): QuotationResource
    {
        return new QuotationResource($service->decline($quotation, $request->user())->load(['rfq', 'items']));
    }

    // ---- Support / warranty / returns ------------------------------------

    public function cases(Request $request): AnonymousResourceCollection
    {
        return SupportCaseResource::collection($request->user()->supportCases()->with(['order', 'orderItem'])->latest('updated_at')->get());
    }

    public function openCase(Request $request, SupportService $support): JsonResponse
    {
        $case = $support->open($request->user(), $request->validate(WebSupport::rules()));

        return (new SupportCaseResource($case->load(['messages', 'order', 'orderItem'])))->response()->setStatusCode(201);
    }

    public function case(Request $request, SupportCase $case): SupportCaseResource
    {
        abort_unless($case->user_id === $request->user()->id, 404);

        return new SupportCaseResource($case->load(['messages', 'order', 'orderItem']));
    }

    public function replyCase(Request $request, SupportCase $case, SupportService $support): SupportCaseResource
    {
        abort_unless($case->user_id === $request->user()->id, 404);
        $support->reply($case, $request->user(), $request->validate(['body' => ['required', 'string', 'max:5000']])['body']);

        return new SupportCaseResource($case->fresh()->load(['messages', 'order', 'orderItem']));
    }

    // ---- Reviews -----------------------------------------------------------

    public function productReviews(Request $request, string $slug, ReviewService $reviews): JsonResponse
    {
        $product = Product::query()->visible()->where('slug', $slug)->firstOrFail();
        $page = $product->approvedReviews()->with('user:id,name')->paginate(10);

        return response()->json([
            'data' => collect($page->items())->map(fn ($r) => ['id' => $r->id, 'rating' => $r->rating, 'title' => $r->title, 'body' => $r->body, 'author' => $r->user?->name, 'date' => $r->created_at->toDateString()]),
            'can_review' => $request->user('sanctum') ? $reviews->canReview($request->user('sanctum'), $product) : false,
            'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total()],
        ]);
    }

    public function submitReview(Request $request, string $slug, ReviewService $reviews): JsonResponse
    {
        $product = Product::query()->visible()->where('slug', $slug)->firstOrFail();
        $reviews->submit($request->user(), $product, $request->validate(WebReviews::rules()));

        return response()->json(['message' => 'Thanks! Your review will appear once it has been checked.'], 201);
    }

    // ---- Push device tokens ------------------------------------------------

    public function registerDevice(Request $request): JsonResponse
    {
        $data = $request->validate(['token' => ['required', 'string', 'max:512'], 'platform' => ['nullable', 'in:android,ios,web']]);
        $request->user()->deviceTokens()->getRelated()->newQuery()->updateOrCreate(
            ['token' => $data['token']],
            ['user_id' => $request->user()->id, 'platform' => $data['platform'] ?? null, 'last_used_at' => now()],
        );

        return response()->json(['registered' => true]);
    }

    public function unregisterDevice(Request $request): JsonResponse
    {
        $request->user()->deviceTokens()->where('token', $request->validate(['token' => ['required', 'string']])['token'])->delete();

        return response()->json(['registered' => false]);
    }

    private function quotationQuery(Request $request)
    {
        $user = $request->user();

        return Quotation::query()->where('status', '!=', QuotationStatus::DRAFT)
            ->where(fn ($q) => $q->where('user_id', $user->id)
                ->orWhere(fn ($g) => $g->whereNull('user_id')->whereHas('rfq', fn ($r) => $r->where('email', $user->email))));
    }
}
