<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ReviewStatus;
use App\Http\Controllers\Controller;
use App\Models\Review;
use App\Services\Reviews\ReviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Enum;
use Inertia\Inertia;
use Inertia\Response;

class ReviewController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('reviews.moderate');
        $status = $request->input('status', 'PENDING');

        return Inertia::render('admin/reviews', [
            'reviews' => Review::query()->with(['product:id,name,slug', 'user:id,name,email'])
                ->when($status !== 'ALL', fn ($q) => $q->where('status', $status))
                ->latest()->paginate(25)->withQueryString()
                ->through(fn (Review $r) => [
                    'id' => $r->id, 'rating' => $r->rating, 'title' => $r->title, 'body' => $r->body, 'status' => $r->status->value,
                    'product' => $r->product?->only(['name', 'slug']), 'author' => $r->user?->name, 'email' => $r->user?->email,
                    'at' => $r->created_at->toFormattedDateString(),
                ]),
            'status' => $status,
        ]);
    }

    public function moderate(Request $request, Review $review, ReviewService $reviews): RedirectResponse
    {
        $this->authorize('reviews.moderate');
        $data = $request->validate(['status' => ['required', new Enum(ReviewStatus::class)]]);
        $reviews->moderate($review, ReviewStatus::from($data['status']), $request->user());

        return back()->with('success', 'Review '.strtolower($data['status']).'.');
    }
}
