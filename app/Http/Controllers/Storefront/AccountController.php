<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Resources\AddressResource;
use App\Http\Resources\OrderResource;
use App\Http\Resources\RfqResource;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AccountController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('dashboard', [
            'orders' => OrderResource::collection($user->orders()->latest()->limit(5)->get()),
            'rfqs' => RfqResource::collection($user->rfqs()->with('items')->latest()->limit(10)->get()),
            'addresses' => AddressResource::collection($user->addresses()->orderByDesc('is_default')->get()),
        ]);
    }
}
