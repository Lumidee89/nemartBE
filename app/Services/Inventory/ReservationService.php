<?php

namespace App\Services\Inventory;

use App\Enums\InventoryMovementType;
use App\Enums\ReservationStatus;
use App\Models\InventoryReservation;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Time-limited stock holds during checkout/payment (PRD §6.3). A hold raises
 * products.reserved_quantity so the stock can't be sold twice; payment
 * consumes it (stock leaves via a SALE movement), expiry releases it.
 */
class ReservationService
{
    public function __construct(private readonly InventoryService $inventory) {}

    /** Caller must already hold a lock on $product inside a transaction. */
    public function hold(Order $order, Product $product, int $quantity): InventoryReservation
    {
        $product->reserved_quantity += $quantity;
        $product->availability = $product->deriveAvailability();
        $product->save();

        return $order->reservations()->create([
            'product_id' => $product->id,
            'quantity' => $quantity,
            'status' => ReservationStatus::ACTIVE,
            'expires_at' => $order->reserved_until,
        ]);
    }

    public function release(Order $order): void
    {
        DB::transaction(function () use ($order) {
            foreach ($order->reservations()->where('status', ReservationStatus::ACTIVE)->lockForUpdate()->get() as $reservation) {
                $product = Product::withTrashed()->lockForUpdate()->find($reservation->product_id);
                $product->reserved_quantity = max(0, $product->reserved_quantity - $reservation->quantity);
                $product->availability = $product->deriveAvailability();
                $product->save();

                $reservation->update(['status' => ReservationStatus::RELEASED]);
            }
        });
    }

    /** Converts holds into actual stock deductions once payment is confirmed. */
    public function consume(Order $order, ?User $actor = null): void
    {
        DB::transaction(function () use ($order, $actor) {
            foreach ($order->reservations()->where('status', ReservationStatus::ACTIVE)->lockForUpdate()->get() as $reservation) {
                $product = Product::withTrashed()->lockForUpdate()->find($reservation->product_id);
                $product->reserved_quantity = max(0, $product->reserved_quantity - $reservation->quantity);
                $product->save();

                $this->inventory->record($product, InventoryMovementType::SALE, $reservation->quantity, "Order {$order->reference}", $actor, $order);
                $reservation->update(['status' => ReservationStatus::CONSUMED]);
            }
        });
    }

    /** Puts consumed stock back (cancellation after payment, before dispatch). */
    public function restock(Order $order, ?User $actor = null): void
    {
        DB::transaction(function () use ($order, $actor) {
            foreach ($order->reservations()->where('status', ReservationStatus::CONSUMED)->lockForUpdate()->get() as $reservation) {
                $product = Product::withTrashed()->find($reservation->product_id);
                $this->inventory->record($product, InventoryMovementType::RETURN, $reservation->quantity, "Cancelled order {$order->reference}", $actor, $order);
                $reservation->update(['status' => ReservationStatus::RELEASED]);
            }
        });
    }
}
