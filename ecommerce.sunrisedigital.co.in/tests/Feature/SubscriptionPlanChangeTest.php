<?php

use App\Models\Order;
use App\Models\Plan;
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

/**
 * @return array{0: Plan, 1: Plan}
 */
function switchablePlans(): array
{
    $growth = Plan::query()->create([
        'name' => 'Growth Plan',
        'slug' => 'growth-plan',
        'monthly_price' => 2000,
        'yearly_price' => 20000,
        'sort_order' => 1,
        'is_active' => true,
    ]);

    $scale = Plan::query()->create([
        'name' => 'Scale Plan',
        'slug' => 'scale-plan',
        'monthly_price' => 10000,
        'yearly_price' => 100000,
        'sort_order' => 2,
        'is_active' => true,
    ]);

    return [$growth, $scale];
}

function planSubscriptionFor(User $user, ?Plan $plan, string $period = 'yearly'): Subscription
{
    $order = Order::query()->create([
        'number' => 'SR-'.strtoupper(fake()->unique()->bothify('????##')),
        'user_id' => $user->id,
        'name' => $user->name,
        'email' => $user->email,
        'status' => 'placed',
        'discount' => 0,
        'gst' => 0,
        'total' => 236000,
    ]);

    if ($plan !== null) {
        $order->items()->create([
            'plan_id' => $plan->id,
            'service_name' => $plan->name,
            'duration_label' => 'Yearly · renews each year',
            'months' => 5,
            'price' => 200000,
            'discount' => 0,
            'gst' => 36000,
        ]);
    }

    return Subscription::query()->create([
        'user_id' => $user->id,
        'order_id' => $order->id,
        'name' => $plan?->name ?? 'Instagram Marketing',
        'period' => $period,
        'total_count' => 5,
        'paid_count' => 1,
        'cycle_amount' => 236000,
        'status' => 'active',
        'razorpay_subscription_id' => 'sub_old',
        'razorpay_payment_id' => 'pay_old',
    ]);
}

function fakeRazorpayForPlanChange(int $cancelStatus = 200): void
{
    Http::fake(function (Request $request) use ($cancelStatus) {
        if (str_contains($request->url(), '/cancel')) {
            return Http::response(['id' => 'sub_old', 'status' => 'cancelled'], $cancelStatus);
        }

        if (str_contains($request->url(), '/plans')) {
            return Http::response(['id' => 'plan_new']);
        }

        return Http::response(['id' => 'sub_new', 'short_url' => 'https://rzp.io/i/new']);
    });
}

test('a plan subscriber can open the change page from their order', function () {
    [$growth, $scale] = switchablePlans();
    $user = User::factory()->create();
    $subscription = planSubscriptionFor($user, $growth);

    $this->actingAs($user)
        ->get(route('orders.show', $subscription->order))
        ->assertOk()
        ->assertSee(route('subscriptions.plan.edit', $subscription));

    $this->actingAs($user)
        ->get(route('subscriptions.plan.edit', $subscription))
        ->assertOk()
        ->assertSee($scale->name);
});

test('a service subscription has no plan to switch', function () {
    $user = User::factory()->create();
    $subscription = planSubscriptionFor($user, null);

    $this->actingAs($user)
        ->get(route('subscriptions.plan.edit', $subscription))
        ->assertNotFound();
});

test('a customer cannot switch another customer\'s plan', function () {
    [$growth, $scale] = switchablePlans();
    $subscription = planSubscriptionFor(User::factory()->create(), $growth);

    $this->actingAs(User::factory()->create())
        ->post(route('subscriptions.plan.update', $subscription), [
            'plan_id' => $scale->id,
            'interval' => 'monthly',
        ])
        ->assertNotFound()
        ->assertSessionMissing('checkout');
});

test('choosing the current plan and billing period is refused', function () {
    [$growth] = switchablePlans();
    $user = User::factory()->create();
    $subscription = planSubscriptionFor($user, $growth, 'yearly');

    $this->actingAs($user)
        ->post(route('subscriptions.plan.update', $subscription), [
            'plan_id' => $growth->id,
            'interval' => 'yearly',
        ])
        ->assertSessionHasErrors('plan_id');
});

test('switching plans goes to checkout and the current plan keeps running until the new one is paid', function () {
    [$growth, $scale] = switchablePlans();
    $user = User::factory()->create();
    $subscription = planSubscriptionFor($user, $growth, 'yearly');
    fakeRazorpayForPlanChange();

    $this->actingAs($user)
        ->post(route('subscriptions.plan.update', $subscription), [
            'plan_id' => $scale->id,
            'interval' => 'monthly',
        ])
        ->assertRedirect(route('checkout.create'));

    $this->get(route('checkout.create'))
        ->assertOk()
        ->assertSee('Scale Plan')
        ->assertSee('replaces your current plan');

    $this->postJson(route('checkout.store'), checkoutCustomer())
        ->assertOk()
        ->assertJsonPath('steps.0.subscription_id', 'sub_new');

    expect($subscription->fresh()->status)->toBe('active');
    Http::assertNotSent(fn (Request $request): bool => str_contains($request->url(), '/cancel'));
});

test('paying for the new plan cancels the plan it replaces', function () {
    [$growth, $scale] = switchablePlans();
    $user = User::factory()->create();
    $subscription = planSubscriptionFor($user, $growth, 'yearly');
    fakeRazorpayForPlanChange();

    $this->actingAs($user)->post(route('subscriptions.plan.update', $subscription), [
        'plan_id' => $scale->id,
        'interval' => 'monthly',
    ]);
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

test('the Razorpay webhook cancels the replaced plan when the new plan is charged', function () {
    [$growth, $scale] = switchablePlans();
    $user = User::factory()->create();
    $subscription = planSubscriptionFor($user, $growth, 'yearly');
    fakeRazorpayForPlanChange();

    $this->actingAs($user)->post(route('subscriptions.plan.update', $subscription), [
        'plan_id' => $scale->id,
        'interval' => 'monthly',
    ]);
    $this->postJson(route('checkout.store'), checkoutCustomer())->assertOk();

    $charged = json_encode([
        'event' => 'subscription.charged',
        'payload' => [
            'subscription' => ['entity' => ['id' => 'sub_new', 'paid_count' => 1, 'short_url' => 'https://rzp.io/i/new']],
            'payment' => ['entity' => ['id' => 'pay_hook', 'status' => 'captured', 'currency' => 'INR', 'amount' => 1180000]],
        ],
    ], JSON_THROW_ON_ERROR);

    $this->call('POST', route('payments.razorpay.webhook'), [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X-Razorpay-Signature' => hash_hmac('sha256', $charged, 'test-secret'),
    ], $charged)->assertNoContent();

    expect(Subscription::query()->where('razorpay_subscription_id', 'sub_new')->value('status'))->toBe('active')
        ->and($subscription->fresh()->status)->toBe('cancelled');
});

test('if Razorpay refuses to cancel the old plan, it stays active instead of being dropped silently', function () {
    [$growth, $scale] = switchablePlans();
    $user = User::factory()->create();
    $subscription = planSubscriptionFor($user, $growth, 'yearly');
    fakeRazorpayForPlanChange(cancelStatus: 500);

    $this->actingAs($user)->post(route('subscriptions.plan.update', $subscription), [
        'plan_id' => $scale->id,
        'interval' => 'monthly',
    ]);
    $this->postJson(route('checkout.store'), checkoutCustomer())->assertOk();

    $this->postJson(route('checkout.payment'), [
        'subscriptions' => [[
            'razorpay_subscription_id' => 'sub_new',
            'razorpay_payment_id' => 'pay_new',
            'razorpay_signature' => hash_hmac('sha256', 'pay_new|sub_new', 'test-secret'),
        ]],
    ])->assertOk();

    expect(Subscription::query()->where('razorpay_subscription_id', 'sub_new')->value('status'))->toBe('active')
        ->and($subscription->fresh()->status)->toBe('active');
});
