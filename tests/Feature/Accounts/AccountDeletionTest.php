<?php

namespace Tests\Feature\Accounts;

use App\Enums\OrderStatus;
use App\Models\Address;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\Cart\CartService;
use App\Services\Orders\CheckoutService;
use Database\Seeders\AccessControlSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Google Play requires in-app account deletion; orders must survive it for tax records. */
class AccountDeletionTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Address $address;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AccessControlSeeder::class);
        config(['nemart.delivery.flat_fee' => '0.00']);
        $this->user = User::factory()->create(['phone' => '08030000000']);
        $this->address = $this->user->addresses()->create(['recipient_name' => 'Ada', 'phone' => '0800', 'line1' => '1 Road', 'city' => 'Ikeja', 'state' => 'Lagos']);
    }

    private function placeOrder(): Order
    {
        $product = Product::factory()->withStock(10)->create();
        app(CartService::class)->add(app(CartService::class)->forUser($this->user), $product, 1);

        return app(CheckoutService::class)->placeOrder($this->user, $this->address);
    }

    private function deleteViaApi(string $password = 'password')
    {
        $token = $this->user->createToken('app')->plainTextToken;

        return $this->withToken($token)->deleteJson('/api/v1/users/me', ['password' => $password]);
    }

    public function test_customer_can_delete_their_account_from_the_app(): void
    {
        $email = $this->user->email;

        $this->deleteViaApi()->assertOk();

        $user = $this->user->fresh();
        $this->assertNotNull($user->account_deleted_at);
        $this->assertSame('Deleted customer', $user->name);
        $this->assertNotSame($email, $user->email);
        $this->assertNull($user->phone);
        $this->assertFalse($user->is_active);
        $this->assertSame(0, $user->addresses()->count());
        $this->assertSame(0, $user->tokens()->count());

        // The old credentials no longer work and the email can be used again.
        $this->postJson('/api/v1/auth/login', ['email' => $email, 'password' => 'password'])->assertStatus(422);
        $this->postJson('/api/v1/auth/register', ['name' => 'Ada', 'email' => $email, 'password' => 'Password123!', 'password_confirmation' => 'Password123!'])
            ->assertSuccessful();
    }

    public function test_wrong_password_is_rejected(): void
    {
        $this->deleteViaApi('wrong')->assertStatus(422)->assertJsonValidationErrors('password');
        $this->assertNull($this->user->fresh()->account_deleted_at);
    }

    public function test_past_orders_are_kept_but_unpaid_ones_are_cancelled(): void
    {
        $delivered = $this->placeOrder();
        $delivered->forceFill(['status' => OrderStatus::DELIVERED])->save();
        $unpaid = $this->placeOrder();

        $this->deleteViaApi()->assertOk();

        $this->assertSame(OrderStatus::DELIVERED, $delivered->fresh()->status);
        $this->assertSame(OrderStatus::CANCELLED, $unpaid->fresh()->status);
        $this->assertSame($this->user->id, $delivered->fresh()->user_id);
    }

    public function test_orders_in_progress_block_deletion(): void
    {
        $order = $this->placeOrder();
        $order->forceFill(['status' => OrderStatus::PROCESSING])->save();

        $this->deleteViaApi()->assertStatus(422)->assertJsonFragment(['code' => 'business_rule_violation']);
        $this->assertNull($this->user->fresh()->account_deleted_at);
    }

    public function test_staff_accounts_cannot_self_delete(): void
    {
        $this->user = User::factory()->staff('inventory_manager')->create();

        $this->deleteViaApi()->assertStatus(422);
        $this->assertNull($this->user->fresh()->account_deleted_at);
    }

    public function test_web_deletion_shows_blocking_reason_in_the_form(): void
    {
        $order = $this->placeOrder();
        $order->forceFill(['status' => OrderStatus::SHIPPED])->save();

        $this->actingAs($this->user)->from('/settings/profile')
            ->delete('/settings/profile', ['password' => 'password'])
            ->assertSessionHasErrors('password')
            ->assertRedirect('/settings/profile');
        $this->assertAuthenticatedAs($this->user);
    }

    public function test_privacy_and_deletion_pages_are_public(): void
    {
        $this->get('/privacy')->assertOk();
        $this->get('/account-deletion')->assertOk();
    }
}
