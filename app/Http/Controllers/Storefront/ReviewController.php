<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\Reviews\ReviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public static function rules(): array
    {
        return [
            'rating' => ['required', 'integer', 'between:1,5'],
            'title' => ['nullable', 'string', 'max:120'],
            'body' => ['nullable', 'string', 'max:3000'],
        ];
    }

    public function store(Request $request, Product $product, ReviewService $reviews): RedirectResponse
    {
        $reviews->submit($request->user(), $product, $request->validate(self::rules()));

        return back()->with('success', 'Thanks! Your review will appear once it has been checked.');
    }
}
