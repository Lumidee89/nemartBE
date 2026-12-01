<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** In-app notification inbox — shared by customers and staff (web + API). */
class NotificationController extends Controller
{
    public function index(Request $request): Response|JsonResponse
    {
        $page = $request->user()->notifications()->latest()->paginate(20);
        $items = collect($page->items())->map(fn ($n) => [
            'id' => $n->id, ...$n->data, 'read' => $n->read_at !== null, 'at' => $n->created_at->toIso8601String(),
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'data' => $items,
                'unread' => $request->user()->unreadNotifications()->count(),
                'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total()],
            ]);
        }

        return Inertia::render('notifications', [
            'notifications' => $items,
            'links' => $page->linkCollection(),
            'isStaff' => $request->user()->is_staff,
        ]);
    }

    public function read(Request $request, string $id): RedirectResponse|JsonResponse
    {
        $notification = $request->user()->notifications()->findOrFail($id);
        $notification->markAsRead();

        if ($request->expectsJson()) {
            return response()->json(['read' => true]);
        }

        // Follow the link only if it points back to this app.
        $url = (string) ($notification->data['url'] ?? '');

        return str_starts_with($url, url('/')) ? redirect()->to($url) : back();
    }

    public function readAll(Request $request): RedirectResponse|JsonResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return $request->expectsJson() ? response()->json(['unread' => 0]) : back();
    }
}
