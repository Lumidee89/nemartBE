<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\QuotationStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\AddressResource;
use App\Http\Resources\QuotationResource;
use App\Models\Quotation;
use App\Services\Quotations\QuotationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class QuotationController extends Controller
{
    public function __construct(private readonly QuotationService $quotations) {}

    public function index(Request $request): Response
    {
        return Inertia::render('storefront/quotations', [
            'quotations' => QuotationResource::collection($this->visible($request)->with('rfq')->latest('sent_at')->get()),
        ]);
    }

    public function show(Request $request, Quotation $quotation): Response
    {
        abort_unless($this->visible($request)->whereKey($quotation->id)->exists(), 404);

        return Inertia::render('storefront/quotation', [
            'quotation' => new QuotationResource($quotation->load(['items', 'rfq'])),
            'addresses' => AddressResource::collection($request->user()->addresses()->orderByDesc('is_default')->get()),
        ]);
    }

    public function accept(Request $request, Quotation $quotation): RedirectResponse
    {
        $data = $request->validate(['address_id' => ['required', 'uuid']]);
        $order = $this->quotations->accept($quotation, $request->user(), $request->user()->addresses()->findOrFail($data['address_id']));

        return redirect()->route('orders.show', $order)->with('success', 'Quotation accepted — complete payment to confirm your order.');
    }

    public function decline(Request $request, Quotation $quotation): RedirectResponse
    {
        $this->quotations->decline($quotation, $request->user());

        return back()->with('success', 'Quotation declined.');
    }

    /** Sent quotations addressed to this customer (by account, or by RFQ email for guest RFQs). */
    private function visible(Request $request)
    {
        $user = $request->user();

        return Quotation::query()->where('status', '!=', QuotationStatus::DRAFT)
            ->where(fn ($q) => $q->where('user_id', $user->id)
                ->orWhere(fn ($g) => $g->whereNull('user_id')->whereHas('rfq', fn ($r) => $r->where('email', $user->email))));
    }
}
