<?php

namespace Tests\Feature\Payments;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\RefundStatus;
use App\Jobs\RefundDuplicatePayment;
use App\Models\Address;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Refund;
use App\Models\User;
use App\Notifications\OrderUpdated;
use App\Notifications\StaffAlert;
use App\Services\Cart\CartService;
use App\Services\Orders\CheckoutService;
use App\Services\Payments\PaymentService;
use App\Services\Payments\RefundService;
use Database\Seeders\AccessControlSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

/** Customers must never be charged twice, and refunds must never go out twice. */
class DoubleChargeProtectionTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Address $address;

    private User $finance;

    /** Paystack verify status per payment reference (default "success"). */
    private array $verifyStatus = [];

    private int $initializeCalls = 0;

    private bool $refundAccepted = true;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AccessControlSeeder::class);
        config(['payments.default' => 'paystack', 'payments.paystack.secret_key' => 'sk_test_secret', 'nemart.delivery.flat_fee' => '0.00']);
        $this->user = User::factory()->create();
        $this->finance = User::factory()->staff('finance_manager')->create();
        $this->address = $this->user->addresses()->create(['recipient_name' => 'Ada', 'phone' => '0800', 'line1' => '1 Road', 'city' => 'Ikeja', 'state' => 'Lagos']);

        Http::fake([
            'api.paystack.co/transaction/initialize' => function ($request) {
                $this->initializeCalls++;

                return Http::response(['status' => true, 'data' => ['authorization_url' => 'https://checkout.paystack.com/'.$request['reference'], 'reference' => $request['reference']]]);
            },
            'api.paystack.co/transaction/verify/*' => function ($request) {
                $reference = basename(parse_url($request->url(), PHP_URL_PATH));
                $payment = Payment::query()->where('reference', $reference)->firstOrFail();

                return Http::response(['status' => true, 'data' => [
                    'status' => $this->verifyStatus[$reference] ?? 'success', 'id' => crc32($reference), 'channel' => 'card',
                    'currency' => 'NGN', 'amount' => (int) round($payment->amount * 100), 'gateway_response' => 'Approved',
                ]]);
            },
            'api.paystack.co/refund' => fn () => $this->refundAccepted
                ? Http::response(['status' => true, 'data' => ['id' => 555]])
                : Http::response(['status' => false, 'message' => 'Transaction has been fully reversed'], 400),
        ]);
    }

    private function fillCart(int $qty = 1): Product
    {
        $product = Product::factory()->withStock(10)->create();
        app(CartService::class)->add(app(CartService::class)->forUser($this->user), $product, $qty);

        return $product;
    }

    private function assertPaid(Order $order): void
    {
        $this->assertSame(PaymentStatus::SUCCESS, $order->payment_status);
        $this->assertNotContains($order->status, [OrderStatus::PENDING_PAYMENT, OrderStatus::CANCELLED]);
    }

    private function paidOrder(): Order
    {
        $order = $this->placeOrder();
        app(PaymentService::class)->verify(app(PaymentService::class)->initiate($order, 'https://example.com/cb'));

        return $order->fresh();
    }

    private function placeOrder(): Order
    {
        $this->fillCart();

        return app(CheckoutService::class)->placeOrder($this->user, $this->address);
    }

    // --- Idempotency keys -------------------------------------------------

    public function test_retried_checkout_with_the_same_key_returns_the_same_order(): void
    {
        $this->fillCart();
        $headers = ['Idempotency-Key' => 'checkout-attempt-0001'];

        $first = $this->actingAs($this->user, 'sanctum')->postJson('/api/v1/checkout', ['address_id' => $this->address->id], $headers)->assertCreated();
        $retry = $this->actingAs($this->user, 'sanctum')->postJson('/api/v1/checkout', ['address_id' => $this->address->id], $headers)->assertCreated();

        $retry->assertHeader('Idempotent-Replayed', 'true');
        $this->assertSame($first->json('order.id'), $retry->json('order.id'));
        $this->assertSame($first->json('payment.reference'), $retry->json('payment.reference'));
        $this->assertSame(1, Order::count());
        $this->assertSame(1, $this->initializeCalls);
    }

    public function test_a_key_cannot_be_reused_for_a_different_request(): void
    {
        $this->fillCart();
        $other = $this->user->addresses()->create(['recipient_name' => 'Ada', 'phone' => '0800', 'line1' => '2 Road', 'city' => 'Ikeja', 'state' => 'Lagos']);
        $headers = ['Idempotency-Key' => 'checkout-attempt-0002'];

        $this->actingAs($this->user, 'sanctum')->postJson('/api/v1/checkout', ['address_id' => $this->address->id], $headers)->assertCreated();
        $this->actingAs($this->user, 'sanctum')->postJson('/api/v1/checkout', ['address_id' => $other->id], $headers)->assertStatus(422);
    }

    public function test_failed_attempts_are_not_stored_so_the_customer_can_retry(): void
    {
        $headers = ['Idempotency-Key' => 'checkout-attempt-0003'];

        // Empty cart → business error, not stored.
        $this->actingAs($this->user, 'sanctum')->postJson('/api/v1/checkout', ['address_id' => $this->address->id], $headers)->assertStatus(422);

        $this->fillCart();
        $this->actingAs($this->user, 'sanctum')->postJson('/api/v1/checkout', ['address_id' => $this->address->id], $headers)
            ->assertCreated()->assertHeaderMissing('Idempotent-Replayed');
    }

    public function test_keys_are_scoped_per_customer(): void
    {
        $order = $this->placeOrder();
        $headers = ['Idempotency-Key' => 'shared-key-123456'];
        $this->actingAs($this->user, 'sanctum')->postJson("/api/v1/orders/{$order->id}/pay", [], $headers)->assertOk();

        $stranger = User::factory()->create();
        $this->actingAs($stranger, 'sanctum')->postJson("/api/v1/orders/{$order->id}/pay", [], $headers)->assertNotFound();
    }

    public function test_web_checkout_honours_the_form_key(): void
    {
        $this->fillCart();
        $payload = ['address_id' => $this->address->id, 'idempotency_key' => 'web-form-key-0001'];

        $this->actingAs($this->user)->post(route('checkout.store'), $payload);
        $this->actingAs($this->user)->post(route('checkout.store'), $payload)->assertHeader('Idempotent-Replayed', 'true');

        $this->assertSame(1, Order::count());
    }

    // --- One live checkout per order ---------------------------------------

    public function test_paying_again_resumes_the_open_checkout_instead_of_starting_a_second_one(): void
    {
        $order = $this->placeOrder();
        $first = app(PaymentService::class)->initiate($order, 'https://example.com/cb');
        $this->verifyStatus[$first->reference] = 'abandoned'; // customer closed the page without paying

        $again = app(PaymentService::class)->initiate($order, 'https://example.com/cb');

        $this->assertSame($first->id, $again->id);
        $this->assertSame($first->authorization_url, $again->authorization_url);
        $this->assertSame(1, $order->payments()->count());
        $this->assertSame(1, $this->initializeCalls);
    }

    public function test_paying_again_after_the_customer_already_paid_is_refused(): void
    {
        $order = $this->paidOrder();

        $this->actingAs($this->user, 'sanctum')->postJson("/api/v1/orders/{$order->id}/pay")
            ->assertStatus(422)->assertJsonPath('message', 'This order has already been paid. Thank you!');

        $this->assertPaid($order->fresh());
        $this->assertSame(1, $order->payments()->count());
    }

    public function test_a_failed_attempt_is_replaced_with_a_new_checkout(): void
    {
        $order = $this->placeOrder();
        $first = app(PaymentService::class)->initiate($order, 'https://example.com/cb');
        $this->verifyStatus[$first->reference] = 'failed';

        $second = app(PaymentService::class)->initiate($order, 'https://example.com/cb');

        $this->assertNotSame($first->id, $second->id);
        $this->assertSame(PaymentStatus::FAILED, $first->fresh()->status);
    }

    // --- Duplicate payments are refunded automatically ----------------------

    private function orderPaidTwice(): array
    {
        $order = $this->placeOrder();
        // Two attempts open at once (e.g. created before this protection, or on two providers).
        $a = $order->payments()->create(['provider' => 'paystack', 'amount' => $order->total, 'currency' => 'NGN', 'authorization_url' => 'https://x/a']);
        $b = $order->payments()->create(['provider' => 'paystack', 'amount' => $order->total, 'currency' => 'NGN', 'authorization_url' => 'https://x/b']);

        app(PaymentService::class)->verify($a);
        app(PaymentService::class)->verify($b);

        return [$order->fresh(), $a->fresh(), $b->fresh()];
    }

    public function test_a_second_successful_payment_is_flagged_and_queued_for_refund(): void
    {
        Queue::fake();
        Notification::fake();

        [$order, $a, $b] = $this->orderPaidTwice();

        $this->assertFalse($a->is_duplicate);
        $this->assertTrue($b->is_duplicate);
        $this->assertPaid($order);
        $this->assertSame($a->id, $order->successfulPayment->id, 'the original payment still settles the order');
        Queue::assertPushed(RefundDuplicatePayment::class, fn ($job) => $job->paymentId === $b->id);
        Notification::assertSentTo($this->finance, StaffAlert::class, fn ($n) => str_contains($n->title, 'Duplicate payment'));
    }

    public function test_the_duplicate_is_refunded_in_full_once_and_the_customer_is_told(): void
    {
        Notification::fake();
        [$order, $a, $b] = $this->orderPaidTwice(); // sync queue: refund runs immediately

        $this->assertSame(PaymentStatus::REFUNDED, $b->fresh()->status);
        $this->assertSame(PaymentStatus::SUCCESS, $a->fresh()->status);
        $this->assertSame('0.00', (string) $order->fresh()->refunded_total, 'order refunds are untouched');
        $this->assertSame(1, Refund::where('payment_id', $b->id)->where('status', RefundStatus::PROCESSED)->where('is_automatic', true)->count());
        Notification::assertSentTo($this->user, OrderUpdated::class, fn ($n) => $n->event === 'duplicate_refund');

        // Staff can open the order (automatic refunds have no staff requester).
        $this->actingAs($this->finance)->get(route('admin.orders.show', $order))->assertOk()
            ->assertInertia(fn ($page) => $page->where('order.refunds.0.by', 'Automatic')->where('order.payments.0.is_duplicate', true));

        // Running the job again (queue retry) does nothing.
        $this->assertNull(app(RefundService::class)->refundDuplicate($b->fresh()));
        $this->assertSame(1, Http::recorded(fn ($r) => str_contains($r->url(), '/refund'))->count());
    }

    public function test_a_rejected_automatic_refund_alerts_finance(): void
    {
        Notification::fake();
        $this->refundAccepted = false;

        [, , $b] = $this->orderPaidTwice();

        $this->assertSame(PaymentStatus::SUCCESS, $b->fresh()->status);
        $this->assertSame(RefundStatus::FAILED, Refund::where('payment_id', $b->id)->sole()->status);
        Notification::assertSentTo($this->finance, StaffAlert::class, fn ($n) => str_contains($n->title, 'Action needed: refund duplicate payment'));
    }

    // --- Refunds never go out twice ----------------------------------------

    public function test_a_refund_in_flight_counts_against_the_refundable_amount(): void
    {
        $order = $this->paidOrder();
        $finance = $this->finance;

        // A first click whose gateway call is still running.
        Refund::create(['payment_id' => $order->successfulPayment->id, 'order_id' => $order->id, 'amount' => $order->total, 'reason' => 'x', 'requested_by' => $finance->id]);

        $this->expectExceptionMessage('There is no captured payment left to refund');
        app(RefundService::class)->refund($order, (string) $order->total, 'double click', $finance);
    }

    public function test_admin_refund_retry_with_the_same_key_is_not_sent_twice(): void
    {
        $order = $this->paidOrder();
        $finance = $this->finance;
        $payload = ['amount' => '100.00', 'reason' => 'Goodwill', 'idempotency_key' => 'refund-form-key-0001'];

        $this->actingAs($finance)->post(route('admin.orders.refund', $order), $payload)->assertSessionHasNoErrors();
        $this->actingAs($finance)->post(route('admin.orders.refund', $order), $payload)->assertHeader('Idempotent-Replayed', 'true');

        $this->assertSame(1, Refund::count());
    }

    // --- Cancelling an order that was just paid ------------------------------

    public function test_customer_cannot_cancel_an_order_whose_payment_just_went_through(): void
    {
        $order = $this->placeOrder();
        $payment = $order->payments()->create(['provider' => 'paystack', 'amount' => $order->total, 'currency' => 'NGN', 'authorization_url' => 'https://x']);

        $this->actingAs($this->user, 'sanctum')->postJson("/api/v1/orders/{$order->id}/cancel")
            ->assertStatus(422)->assertJsonPath('message', fn ($m) => str_contains($m, 'has just been confirmed'));

        $this->assertPaid($order->fresh());
        $this->assertSame(PaymentStatus::SUCCESS, $payment->fresh()->status);
    }
}
