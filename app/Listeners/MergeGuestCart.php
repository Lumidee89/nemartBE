<?php

namespace App\Listeners;

use App\Models\User;
use App\Services\Cart\CartService;
use Illuminate\Auth\Events\Login;

/** Carry a guest's session cart into their account on sign-in. */
class MergeGuestCart
{
    public function __construct(private readonly CartService $carts) {}

    public function handle(Login $event): void
    {
        if (! $event->user instanceof User || ! app()->bound('session')) {
            return;
        }

        if ($token = session()->pull('cart_token')) {
            $this->carts->mergeSessionIntoUser($token, $event->user);
        }
    }
}
