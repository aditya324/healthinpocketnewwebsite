<?php

use App\Models\Order;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(function () {
    config([
        'services.razorpay.key' => 'rzp_test_example',
        'services.razorpay.secret' => 'test-secret',
    ]);
});

function subscriptionFor(User $user, string $status = 'active', string $razorpayId = 'sub_pause_test'): Subscription
{
    $order = Order::query()->create([
        'number' => 'SR-'.strtoupper(fake()->unique()->bothify('????##')),
        'user_id' => $user->id,
        'name' => $user->name,
        'email' => $user->email,
        'status' => 'placed',
        'discount' => 0,
        'gst' => 18,
        'total' => 1180,
    ]);

    return Subscription::query()->create([
        'user_id' => $user->id,
        'order_id' => $order->id,
        'name' => 'Instagram Marketing',
        'period' => 'monthly',
        'total_count' => 6,
        'paid_count' => 1,
        'cycle_amount' => 1180,
        'status' => $status,
        'razorpay_subscription_id' => $razorpayId,
        'razorpay_payment_id' => 'pay_first',
    ]);
}

test('a customer can pause renewals and Razorpay is told to stop charging', function () {
    $user = User::factory()->create();
    $subscription = subscriptionFor($user);
    Http::fake(['api.razorpay.com/*' => Http::response(['id' => 'sub_pause_test', 'status' => 'paused'])]);

    $this->actingAs($user)
        ->post(route('subscriptions.pause', $subscription))
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($subscription->fresh()->status)->toBe('paused');

    Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), '/subscriptions/sub_pause_test/pause')
        && $request->data()['pause_at'] === 'now');
});

test('a paused subscription can be resumed', function () {
    $user = User::factory()->create();
    $subscription = subscriptionFor($user, 'paused');
    Http::fake(['api.razorpay.com/*' => Http::response(['id' => 'sub_pause_test', 'status' => 'active'])]);

    $this->actingAs($user)
        ->post(route('subscriptions.resume', $subscription))
        ->assertRedirect();

    expect($subscription->fresh()->status)->toBe('active');

    Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), '/subscriptions/sub_pause_test/resume')
        && $request->data()['resume_at'] === 'now');
});

test('a subscription that Razorpay refuses to pause stays active', function () {
    $user = User::factory()->create();
    $subscription = subscriptionFor($user);
    Http::fake(['api.razorpay.com/*' => Http::response(['error' => ['description' => 'Subscription is not active.']], 400)]);

    $this->actingAs($user)
        ->post(route('subscriptions.pause', $subscription))
        ->assertSessionHasErrors('subscription');

    expect($subscription->fresh()->status)->toBe('active');
});

test('a customer cannot pause another customer\'s subscription', function () {
    $owner = User::factory()->create();
    $subscription = subscriptionFor($owner);
    Http::fake();

    $this->actingAs(User::factory()->create())
        ->post(route('subscriptions.pause', $subscription))
        ->assertNotFound();

    expect($subscription->fresh()->status)->toBe('active');
    Http::assertNothingSent();
});

test('a paused subscription offers resume and not pause', function () {
    $user = User::factory()->create();
    $order = subscriptionFor($user, 'paused')->order;

    $this->actingAs($user)
        ->get(route('orders.show', $order))
        ->assertOk()
        ->assertSee('Resume renewals')
        ->assertDontSee('Pause renewals');
});

test('Razorpay pause and resume events update the subscription status', function () {
    $user = User::factory()->create();
    $subscription = subscriptionFor($user);

    $paused = json_encode([
        'event' => 'subscription.paused',
        'payload' => ['subscription' => ['entity' => ['id' => 'sub_pause_test']]],
    ], JSON_THROW_ON_ERROR);

    test()->call('POST', route('payments.razorpay.webhook'), [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X-Razorpay-Signature' => hash_hmac('sha256', $paused, 'test-secret'),
    ], $paused)->assertNoContent();

    expect($subscription->fresh()->status)->toBe('paused');

    $resumed = json_encode([
        'event' => 'subscription.resumed',
        'payload' => ['subscription' => ['entity' => ['id' => 'sub_pause_test']]],
    ], JSON_THROW_ON_ERROR);

    test()->call('POST', route('payments.razorpay.webhook'), [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X-Razorpay-Signature' => hash_hmac('sha256', $resumed, 'test-secret'),
    ], $resumed)->assertNoContent();

    expect($subscription->fresh()->status)->toBe('active');
});
