<?php

namespace App\Http\Middleware;

use App\Models\Cart;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Inertia\Middleware;
use Tighten\Ziggy\Ziggy;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'email_verified_at' => $user->email_verified_at,
                    'is_staff' => $user->is_staff,
                    'created_at' => $user->created_at,
                    'updated_at' => $user->updated_at,
                ] : null,
                'permissions' => $user?->permissionNames() ?? [],
            ],
            'cartCount' => fn () => $this->cartCount($request),
            'unreadNotifications' => fn () => $user?->unreadNotifications()->count() ?? 0,
            'navCategories' => fn () => Cache::remember('nav.categories', 600, fn () => Category::query()
                ->roots()->active()->orderBy('sort_order')
                ->with(['children' => fn ($q) => $q->active()->select('id', 'parent_id', 'name', 'slug', 'sort_order')])
                ->get(['id', 'name', 'slug', 'icon', 'regulatory_class'])
                ->map(fn ($c) => [
                    'name' => $c->name, 'slug' => $c->slug, 'icon' => $c->icon, 'regulatory_class' => $c->regulatory_class->value,
                    'children' => $c->children->map(fn ($s) => ['name' => $s->name, 'slug' => $s->slug])->all(),
                ])->all()),
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
            'ziggy' => fn (): array => [
                ...(new Ziggy)->toArray(),
                'location' => $request->url(),
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }

    private function cartCount(Request $request): int
    {
        $query = Cart::query();

        if ($request->user()) {
            $query->where('user_id', $request->user()->id);
        } elseif ($token = $request->session()->get('cart_token')) {
            $query->where('session_id', $token);
        } else {
            return 0;
        }

        return (int) $query->withSum('items', 'quantity')->first()?->items_sum_quantity;
    }
}
