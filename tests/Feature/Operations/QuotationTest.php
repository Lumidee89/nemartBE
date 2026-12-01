<?php

namespace Tests\Feature\Operations;

use App\Actions\SubmitRfq;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Quotation;
use App\Models\User;
use App\Notifications\QuotationSent;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;

class QuotationTest extends OperationsTestCase
{
    private function rfqWithQuote(?User $owner = null, string $email = 'buyer@example.com'): Quotation
    {
        $product = $this->product(price: '90000.00');
        $rfq = app(SubmitRfq::class)([
            'contact_name' => 'Buyer', 'email' => $email,
            'items' => [['product_id' => $product->id, 'description' => '4MP cameras', 'quantity' => 40], ['description' => 'Installation', 'quantity' => 1]],
        ], $owner);

        $staff = User::factory()->staff('procurement_manager')->create();
        $this->actingAs($staff)->post(route('admin.quotations.create', $rfq))->assertRedirect();
        $quotation = Quotation::first();

        $this->actingAs($staff)->put(route('admin.quotations.update', $quotation), [
            'delivery_fee' => '25000.00', 'valid_until' => now()->addDays(10)->toDateString(),
            'items' => [
                ['product_id' => $product->id, 'description' => '4MP cameras', 'quantity' => 40, 'unit_price' => '85000.00'],
                ['description' => 'Installation', 'quantity' => 1, 'unit_price' => '300000.00'],
            ],
        ])->assertSessionHasNoErrors();

        $this->actingAs($staff)->post(route('admin.quotations.send', $quotation))->assertSessionHasNoErrors();

        return $quotation->fresh();
    }

    public function test_full_rfq_to_paid_order_flow(): void
    {
        Notification::fake();
        $quotation = $this->rfqWithQuote($this->customer, $this->customer->email);

        $this->assertSame('3725000.00', $quotation->total);
        $this->assertSame('QUOTED', $quotation->rfq->status->value);
        Notification::assertSentTo($this->customer, QuotationSent::class);

        Sanctum::actingAs($this->customer);
        $this->getJson('/api/v1/quotations')->assertJsonCount(1)->assertJsonPath('0.can_accept', true);
        $res = $this->postJson("/api/v1/quotations/{$quotation->id}/accept", ['address_id' => $this->address->id])->assertCreated();

        $order = Order::find($res->json('order.id'));
        $this->assertSame('3725000.00', $order->total);
        $this->assertSame($quotation->id, $order->quotation_id);
        $this->assertCount(2, $order->items);

        $paid = $this->pay($order);
        $this->assertSame(OrderStatus::PROCUREMENT_PENDING, $paid->status, 'quoted goods are procured for the order');
        $this->assertSame('ACCEPTED', $quotation->fresh()->status->value);
    }

    public function test_guest_rfq_quotation_is_visible_to_matching_email_and_not_others(): void
    {
        Notification::fake();
        $quotation = $this->rfqWithQuote(null, $this->customer->email);

        $this->actingAs(User::factory()->create())->get(route('quotations.show', $quotation))->assertNotFound();
        $this->actingAs($this->customer)->get(route('quotations.show', $quotation))->assertOk();
    }

    public function test_expired_or_declined_quotation_cannot_be_accepted(): void
    {
        Notification::fake();
        $quotation = $this->rfqWithQuote($this->customer, $this->customer->email);
        $quotation->forceFill(['valid_until' => now()->subDay()])->save();

        Sanctum::actingAs($this->customer);
        $this->postJson("/api/v1/quotations/{$quotation->id}/accept", ['address_id' => $this->address->id])->assertUnprocessable();

        $this->artisan('nemart:expire-quotations')->assertSuccessful();
        $this->assertSame('EXPIRED', $quotation->fresh()->status->value);
    }
}
