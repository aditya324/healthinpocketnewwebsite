<?php

use App\Mail\OnboardingReminderMail;
use App\Mail\QuoteFollowUpMail;
use App\Mail\RenewalReminderMail;
use App\Mail\WishlistDealMail;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Quote;
use App\Models\Service;
use App\Models\Subscription;
use App\Models\User;
use App\Models\WishlistItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

beforeEach(function () {
    config([
        'services.razorpay.key' => 'rzp_test_example',
        'services.razorpay.secret' => 'test-secret',
    ]);
});

function orderWithOpenQuestions(User $user, string $status = 'placed', bool $answered = false): Order
{
    $order = Order::query()->create([
        'number' => 'SR-'.strtoupper(fake()->unique()->bothify('????##')),
        'user_id' => $user->id,
        'name' => $user->name,
        'email' => $user->email,
        'status' => $status,
        'discount' => 0,
        'gst' => 18,
        'total' => 1180,
    ]);

    OrderItem::query()->create([
        'order_id' => $order->id,
        'service_name' => 'Instagram Marketing',
        'duration_label' => 'Monthly',
        'months' => 1,
        'price' => 1000,
        'discount' => 0,
        'gst' => 180,
        'onboarding' => [
            'questions' => [['question' => 'What is your brand name?', 'answer' => $answered ? 'Sunrise' : null]],
            'completed_at' => $answered ? now()->toIso8601String() : null,
        ],
    ]);

    Order::query()->whereKey($order->id)->update(['created_at' => now()->subDays(3)]);

    return $order->fresh();
}

test('a customer who has not answered onboarding gets one reminder two days after paying', function () {
    Mail::fake();
    $order = orderWithOpenQuestions(User::factory()->create());

    $this->artisan('store:send-onboarding-reminders')->assertSuccessful();
    $this->artisan('store:send-onboarding-reminders')->assertSuccessful();

    Mail::assertSentCount(1);
    Mail::assertSent(OnboardingReminderMail::class, fn (OnboardingReminderMail $mail): bool => $mail->order->is($order));
    expect($order->fresh()->onboarding_reminded_at)->not->toBeNull();
});

test('a customer who has already answered onboarding gets no reminder', function () {
    Mail::fake();
    orderWithOpenQuestions(User::factory()->create(), 'placed', true);

    $this->artisan('store:send-onboarding-reminders');

    Mail::assertNothingSent();
});

test('a new order gets no onboarding reminder yet', function () {
    Mail::fake();
    $order = orderWithOpenQuestions(User::factory()->create());
    Order::query()->whereKey($order->id)->update(['created_at' => now()]);

    $this->artisan('store:send-onboarding-reminders');

    Mail::assertNothingSent();
});

test('an unpaid quote gets one follow-up three days after the price was sent', function () {
    Mail::fake();
    $service = Service::query()->where('slug', 'growth-marketing-partner')->firstOrFail();
    $quote = Quote::query()->create([
        'service_id' => $service->id,
        'name' => 'Asha',
        'email' => 'asha@example.com',
        'message' => 'Need a plan.',
        'status' => 'replied',
        'quoted_price' => 20000,
        'reply' => 'Here is your price.',
        'pay_token' => Quote::makePayToken(),
    ]);
    Quote::query()->whereKey($quote->id)->update(['updated_at' => now()->subDays(4)]);

    $this->artisan('store:send-quote-follow-ups')->assertSuccessful();
    $this->artisan('store:send-quote-follow-ups');

    Mail::assertSentCount(1);
    Mail::assertSent(QuoteFollowUpMail::class, fn (QuoteFollowUpMail $mail): bool => $mail->hasTo('asha@example.com'));
    expect($quote->fresh()->follow_up_sent_at)->not->toBeNull();
});

test('a quote that has been paid gets no follow-up', function () {
    Mail::fake();
    $service = Service::query()->where('slug', 'growth-marketing-partner')->firstOrFail();
    $quote = Quote::query()->create([
        'service_id' => $service->id,
        'name' => 'Asha',
        'email' => 'asha@example.com',
        'message' => 'Need a plan.',
        'status' => 'replied',
        'quoted_price' => 20000,
        'reply' => 'Here is your price.',
        'pay_token' => Quote::makePayToken(),
    ]);
    Order::query()->create([
        'number' => 'SR-QUOTE1',
        'quote_id' => $quote->id,
        'user_id' => User::factory()->create()->id,
        'name' => 'Asha',
        'email' => 'asha@example.com',
        'status' => 'placed',
        'discount' => 0,
        'gst' => 18,
        'total' => 23600,
    ]);
    Quote::query()->whereKey($quote->id)->update(['updated_at' => now()->subDays(4)]);

    $this->artisan('store:send-quote-follow-ups');

    Mail::assertNothingSent();
});

test('a subscription renewing within three days gets one reminder', function () {
    Mail::fake();
    $user = User::factory()->create();
    $subscription = subscriptionForRenewal($user, now()->addDays(2)->timestamp);

    $this->artisan('store:send-renewal-reminders')->assertSuccessful();
    $this->artisan('store:send-renewal-reminders');

    Mail::assertSentCount(1);
    Mail::assertSent(RenewalReminderMail::class, fn (RenewalReminderMail $mail): bool => $mail->subscription->is($subscription));
    expect($subscription->fresh()->renewal_reminded_for)->not->toBeNull();
});

test('a subscription renewing in more than three days gets no reminder yet', function () {
    Mail::fake();
    subscriptionForRenewal(User::factory()->create(), now()->addDays(10)->timestamp);

    $this->artisan('store:send-renewal-reminders');

    Mail::assertNothingSent();
});

test('a wishlisted service on deal alerts the customer once, and again after a new deal', function () {
    Mail::fake();
    $user = User::factory()->create();
    $service = Service::query()->where('slug', 'growth-marketing-partner')->firstOrFail();
    $item = WishlistItem::query()->create(['user_id' => $user->id, 'service_id' => $service->id]);
    $service->update(['is_deal' => true, 'deal_ends_at' => now()->addDays(5)]);

    $this->artisan('store:send-wishlist-deal-alerts');
    $this->artisan('store:send-wishlist-deal-alerts');

    Mail::assertSentCount(1);
    Mail::assertSent(WishlistDealMail::class, fn (WishlistDealMail $mail): bool => $mail->item->is($item));

    $service->update(['is_deal' => false]);
    $this->artisan('store:send-wishlist-deal-alerts');
    expect($item->fresh()->deal_alerted_at)->toBeNull();

    $service->update(['is_deal' => true]);
    $this->artisan('store:send-wishlist-deal-alerts');

    Mail::assertSentCount(2);
});

test('a service that is not on deal does not alert the wishlist', function () {
    Mail::fake();
    $service = Service::query()->where('slug', 'growth-marketing-partner')->firstOrFail();
    $service->update(['is_deal' => false]);
    WishlistItem::query()->create(['user_id' => User::factory()->create()->id, 'service_id' => $service->id]);

    $this->artisan('store:send-wishlist-deal-alerts');

    Mail::assertNothingSent();
});

function subscriptionForRenewal(User $user, int $chargeAt): Subscription
{
    Http::fake([
        'api.razorpay.com/*' => Http::response(['id' => 'sub_remind', 'status' => 'active', 'charge_at' => $chargeAt]),
    ]);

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
        'status' => 'active',
        'razorpay_subscription_id' => 'sub_remind',
        'razorpay_payment_id' => 'pay_first',
    ]);
}
