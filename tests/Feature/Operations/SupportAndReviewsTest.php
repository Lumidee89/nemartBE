<?php

namespace Tests\Feature\Operations;

use App\Models\Review;
use App\Models\SupportCase;
use App\Models\User;
use App\Notifications\SupportCaseUpdated;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;

class SupportAndReviewsTest extends OperationsTestCase
{
    public function test_warranty_requires_delivery_then_staff_reply_notifies_customer(): void
    {
        $product = $this->product(attrs: ['warranty_months' => 12]);
        $order = $this->pay($this->placeOrder([[$product, 1]]));
        $item = $order->items->first();
        Sanctum::actingAs($this->customer);

        $payload = ['type' => 'WARRANTY', 'order_id' => $order->id, 'order_item_id' => $item->id, 'subject' => 'Not powering on', 'message' => 'Camera stopped working.'];
        $this->postJson('/api/v1/support-cases', $payload)->assertUnprocessable();

        $this->deliver($order);
        $caseId = $this->postJson('/api/v1/support-cases', $payload)->assertCreated()->assertJsonPath('reference', fn ($r) => str_starts_with($r, 'WTY-'))->json('id');

        Notification::fake();
        $support = User::factory()->staff('customer_support')->create();
        $case = SupportCase::find($caseId);
        $this->actingAs($support)->post(route('admin.support.reply', $case), ['body' => 'Please send it in for repair.'])->assertSessionHasNoErrors();
        $this->actingAs($support)->patch(route('admin.support.update', $case), ['status' => 'RESOLVED', 'resolution' => 'REPAIR']);

        Notification::assertSentTo($this->customer, SupportCaseUpdated::class);
        $this->assertSame('RESOLVED', $case->fresh()->status->value);

        Sanctum::actingAs($this->customer);
        $this->getJson("/api/v1/support-cases/{$caseId}")->assertJsonCount(2, 'messages');
    }

    public function test_return_window_is_enforced(): void
    {
        $order = $this->deliver($this->pay($this->placeOrder([[$this->product(), 1]])));
        $this->travel(config('nemart.return_window_days') + 1)->days();
        Sanctum::actingAs($this->customer);

        $this->postJson('/api/v1/support-cases', ['type' => 'RETURN', 'order_id' => $order->id, 'order_item_id' => $order->items->first()->id, 'subject' => 'Return', 'message' => 'x'])
            ->assertUnprocessable();
    }

    public function test_customers_cannot_read_others_cases(): void
    {
        Sanctum::actingAs($this->customer);
        $id = $this->postJson('/api/v1/support-cases', ['type' => 'SUPPORT', 'subject' => 'Question', 'message' => 'Hi'])->assertCreated()->json('id');

        Sanctum::actingAs(User::factory()->create());
        $this->getJson("/api/v1/support-cases/{$id}")->assertNotFound();
    }

    public function test_only_verified_purchasers_review_and_moderation_drives_rating(): void
    {
        $product = $this->product();
        Sanctum::actingAs($this->customer);
        $this->postJson("/api/v1/products/{$product->slug}/reviews", ['rating' => 5])->assertUnprocessable();

        $this->deliver($this->pay($this->placeOrder([[$product, 1]])));
        $this->postJson("/api/v1/products/{$product->slug}/reviews", ['rating' => 4, 'title' => 'Solid'])->assertCreated();
        $this->assertSame(0, $product->fresh()->rating_count, 'pending reviews do not count');

        $mod = User::factory()->staff('customer_support')->create();
        $this->actingAs($mod)->post(route('admin.reviews.moderate', Review::first()), ['status' => 'APPROVED']);

        $this->assertSame(1, $product->fresh()->rating_count);
        $this->assertSame('4.00', $product->fresh()->rating_average);
        $this->getJson("/api/v1/products/{$product->slug}/reviews")->assertJsonCount(1, 'data');
    }
}
