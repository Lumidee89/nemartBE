<?php

namespace Tests\Feature\Operations;

use App\Models\User;
use App\Notifications\Channels\FcmChannel;
use App\Notifications\OrderUpdated;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;

class NotificationsTest extends OperationsTestCase
{
    public function test_order_milestones_land_in_inbox_and_api(): void
    {
        $this->pay($this->placeOrder([[$this->product(), 1]]));

        $kinds = $this->customer->notifications()->pluck('data')->map(fn ($d) => $d['title'])->all();
        $this->assertTrue(collect($kinds)->contains(fn ($t) => str_contains($t, 'received')));
        $this->assertTrue(collect($kinds)->contains(fn ($t) => str_contains($t, 'Payment confirmed')));

        Sanctum::actingAs($this->customer);
        $res = $this->getJson('/api/v1/notifications')->assertOk();
        $this->assertSame(2, $res->json('unread'));
        $this->postJson('/api/v1/notifications/read-all')->assertJsonPath('unread', 0);
    }

    public function test_staff_get_alerts_for_paid_orders(): void
    {
        $manager = User::factory()->staff('order_manager')->create();
        $this->pay($this->placeOrder([[$this->product(), 1]]));

        $this->assertStringContainsString('New paid order', $manager->notifications()->first()->data['title']);
        $this->actingAs($manager)->get(route('notifications.index'))->assertOk();
    }

    public function test_device_registration_and_push_is_skipped_when_fcm_unconfigured(): void
    {
        Sanctum::actingAs($this->customer);
        $this->postJson('/api/v1/devices', ['token' => 'tok-123', 'platform' => 'android'])->assertOk();
        $this->assertDatabaseHas('device_tokens', ['user_id' => $this->customer->id, 'platform' => 'android']);

        Http::fake();
        $this->assertFalse(FcmChannel::configured());
        $this->customer->notifyNow(new OrderUpdated($this->placeOrder([[$this->product(), 1]]), 'placed'));
        Http::assertNothingSent();
    }
}
