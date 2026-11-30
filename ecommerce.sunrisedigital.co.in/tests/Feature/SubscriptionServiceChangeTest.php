<?php

use App\Models\Order;
use App\Models\Service;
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

function monthlyServiceSubscriptionFor(User $user, Service $service, string $status = 'active'): Subscription
{
    $order = Order::query()->create([
        'number' => 'SR-'.strtoupper(fake()->unique()->bothify('????##')),
        'user_id' => $user->id,
        'name' => $user->name,
        'email' => $user->email,
        'status' => 'placed',
        'discount' => 0,
        'gst' => 0,
        'total' => $service->price,
    ]);

    $order->items()->create([
        'service_id' => $service->id,
        'service_name' => $service->name,
        'duration_label' => 'Monthly · renews monthly',
        'months' => 1,
        'price' => $service->price,
        'discount' => 0,
        'gst' => 0,
    ]);

    return Subscription::query()->create([
        'user_id' => $user->id,
        'order_id' => $order->id,
        'name' => $service->name,
        'period' => 'monthly',
        'total_count' => 1,
        'paid_count' => 1,
        'cycle_amount' => $service->price,
        'status' => $status,
        'razorpay_subscription_id' => 'sub_old',
        'razorpay_payment_id' => 'pay_old',
    ]);
}

function fakeRazorpayForServiceChange(): void
{
    Http::fake(function (Request $request) {
        if (str_contains($request->url(), '/cancel')) {
            return Http::response(['id' => 'sub_old', 'status' => 'cancelled']);
        }

        if (str_contains($request->url(), '/plans')) {
            return Http::response(['id' => 'plan_new']);
        }

        return Http::response(['id' => 'sub_new', 'short_url' => 'https://rzp.io/i/new']);
    });
}

test('a monthly service subscriber can open the change page from their order', function () {
    $current = Service::query()->where('slug', 'instagram-marketing')->firstOrFail();
    $target = Service::query()->where('slug', 'high-conversion-google-ads')->firstOrFail();
    $user = User::factory()->create();
    $subscription = monthlyServiceSubscriptionFor($user, $current);

    $this->actingAs($user)
        ->get(route('orders.show', $subscription->order))
        ->assertOk()
        ->assertSee(route('subscriptions.service.edit', $subscription));

    $this->actingAs($user)
        ->get(route('subscriptions.service.edit', $subscription))
        ->assertOk()
        ->assertSee($target->name);
});

test('a cancelled service subscription cannot be switched', function () {
    $current = Service::query()->where('slug', 'instagram-marketing')->firstOrFail();
    $user = User::factory()->create();
    $subscription = monthlyServiceSubscriptionFor($user, $current, 'cancelled');

    $this->actingAs($user)
        ->get(route('subscriptions.service.edit', $subscription))
        ->assertNotFound();
});

test('a customer cannot switch another customer\'s service', function () {
    $current = Service::query()->where('slug', 'instagram-marketing')->firstOrFail();
    $target = Service::query()->where('slug', 'high-conversion-google-ads')->firstOrFail();
    $subscription = monthlyServiceSubscriptionFor(User::factory()->create(), $current);

    $this->actingAs(User::factory()->create())
        ->post(route('subscriptions.service.update', $subscription), ['service_id' => $target->id])
        ->assertNotFound()
        ->assertSessionMissing('checkout');
});

test('a customer cannot switch to a service they already own', function () {
    $current = Service::query()->where('slug', 'instagram-marketing')->firstOrFail();
    $user = User::factory()->create();
    $subscription = monthlyServiceSubscriptionFor($user, $current);

    $this->actingAs($user)
        ->post(route('subscriptions.service.update', $subscription), ['service_id' => $current->id])
        ->assertSessionHasErrors('service_id');
});

test('switching service goes to checkout and the current service keeps running until the new one is paid', function () {
    $current = Service::query()->where('slug', 'instagram-marketing')->firstOrFail();
    $target = Service::query()->where('slug', 'high-conversion-google-ads')->firstOrFail();
    $user = User::factory()->create();
    $subscription = monthlyServiceSubscriptionFor($user, $current);
    fakeRazorpayForServiceChange();

    $this->actingAs($user)
        ->post(route('subscriptions.service.update', $subscription), ['service_id' => $target->id])
        ->assertRedirect(route('checkout.create'));

    $this->get(route('checkout.create'))
        ->assertOk()
        ->assertSee($target->name)
        ->assertSee('replaces your current service');

    $this->postJson(route('checkout.store'), checkoutCustomer())
        ->assertOk()
        ->assertJsonPath('steps.0.subscription_id', 'sub_new');

    expect($subscription->fresh()->status)->toBe('active');
    Http::assertNotSent(fn (Request $request): bool => str_contains($request->url(), '/cancel'));
});

test('paying for the new service cancels the one it replaces', function () {
    $current = Service::query()->where('slug', 'instagram-marketing')->firstOrFail();
    $target = Service::query()->where('slug', 'high-conversion-google-ads')->firstOrFail();
    $user = User::factory()->create();
    $subscription = monthlyServiceSubscriptionFor($user, $current);
    fakeRazorpayForServiceChange();

    $this->actingAs($user)->post(route('subscriptions.service.update', $subscription), ['service_id' => $target->id]);
    $this->postJson(route('checkout.store'), checkoutCustomer())->assertOk();

    $this->postJson(route('checkout.payment'), [
        'subscriptions' => [[
            'razorpay_subscription_id' => 'sub_new',
            'razorpay_payment_id' => 'pay_new',
            'razorpay_signature' => hash_hmac('sha256', 'pay_new|sub_new', 'test-secret'),
        ]],
    ])->assertOk();

    $newSubscription = Subscription::query()->where('razorpay_subscription_id', 'sub_new')->firstOrFail();

    expect($newSubscription->status)->toBe('active')
        ->and($newSubscription->replaces_subscription_id)->toBe($subscription->id)
        ->and($subscription->fresh()->status)->toBe('cancelled');

    Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), '/subscriptions/sub_old/cancel'));
});
