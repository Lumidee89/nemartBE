<?php

namespace App\Http\Controllers\Storefront;

use App\Actions\SubmitRfq;
use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class RfqController extends Controller
{
    public function create(Request $request): Response
    {
        $product = $request->filled('product')
            ? Product::query()->visible()->where('slug', $request->string('product'))->first(['id', 'name', 'sku', 'model'])
            : null;

        return Inertia::render('storefront/rfq', [
            'prefill' => [
                'contact_name' => $request->user()?->name ?? '',
                'email' => $request->user()?->email ?? '',
                'phone' => $request->user()?->phone ?? '',
                'product' => $product,
            ],
        ]);
    }

    public function store(Request $request, SubmitRfq $submit): RedirectResponse
    {
        $rfq = $submit($request->validate(SubmitRfq::rules()), $request->user());

        return redirect()->route('rfq.create')->with('success', "RFQ {$rfq->reference} submitted. Our sales team will respond with a quotation.");
    }
}
