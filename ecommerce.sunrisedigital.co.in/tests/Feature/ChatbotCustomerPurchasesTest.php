<?php

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

function fakeGeminiReply(string $text): void
{
    config(['services.gemini.key' => 'test-key']);
    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [['content' => ['parts' => [['text' => $text]]]]],
        ]),
    ]);
}

function customerOrder(User $user, string $status = 'placed'): Order
{
    $order = Order::query()->create([
        'number' => 'SR-'.strtoupper(fake()->unique()->bothify('????##')),
        'user_id' => $user->id,
        'name' => $user->name,
        'email' => $user->email,
        'billing_address' => '12 Secret Lane',
        'status' => $status,
        'razorpay_payment_id' => 'pay_secret_order',
        'discount' => 0,
        'gst' => 180,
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
    ]);

    return $order;
}

function customerSubscription(User $user, Order $order, string $status = 'active'): Subscription
{
    return Subscription::query()->create([
        'user_id' => $user->id,
        'order_id' => $order->id,
        'name' => 'Instagram Marketing',
        'period' => 'monthly',
        'total_count' => 6,
        'paid_count' => 1,
        'cycle_amount' => 1180,
        'status' => $status,
        'razorpay_subscription_id' => 'sub_secret_123',
        'razorpay_payment_id' => 'pay_secret_sub',
        'short_url' => 'https://rzp.io/secret',
    ]);
}

test('a signed-in customer\'s own packages and orders are sent to Gemini', function () {
    fakeGeminiReply('You are on the Instagram Marketing package.');
    $user = User::factory()->create();
    $order = customerOrder($user);
    customerSubscription($user, $order);

    $this->actingAs($user)
        ->postJson(route('chatbot.message'), ['message' => 'What package do I have?'])
        ->assertOk()
        ->assertJsonPath('reply', 'You are on the Instagram Marketing package.');

    Http::assertSent(function (Request $request) use ($order): bool {
        $prompt = $request->data()['systemInstruction']['parts'][0]['text'];

        return str_contains($prompt, 'Instagram Marketing | Status: Active | Billing: Monthly, ₹1,180 per cycle')
            && str_contains($prompt, $order->number.' | Placed: ')
            && str_contains($prompt, 'Status: Placed | Total: ₹1,180 | Items: Instagram Marketing (Monthly)')
            && ! str_contains($prompt, 'nobody is signed in');
    });
});

test('payment details, billing address, and payment links are not sent to Gemini', function () {
    fakeGeminiReply('Here is your package.');
    $user = User::factory()->create();
    $order = customerOrder($user);
    customerSubscription($user, $order);

    $this->actingAs($user)
        ->postJson(route('chatbot.message'), ['message' => 'Show my orders'])
        ->assertOk();

    Http::assertSent(function (Request $request) use ($user): bool {
        $prompt = $request->data()['systemInstruction']['parts'][0]['text'];

        return ! str_contains($prompt, 'pay_secret_order')
            && ! str_contains($prompt, 'pay_secret_sub')
            && ! str_contains($prompt, 'sub_secret_123')
            && ! str_contains($prompt, 'rzp.io/secret')
            && ! str_contains($prompt, '12 Secret Lane')
            && ! str_contains($prompt, $user->email);
    });
});

test('another customer\'s purchases are never sent to Gemini', function () {
    fakeGeminiReply('Here is what you have.');
    $user = User::factory()->create();
    $otherOrder = customerOrder(User::factory()->create());
    customerSubscription($otherOrder->user, $otherOrder);

    $this->actingAs($user)
        ->postJson(route('chatbot.message'), ['message' => 'Which packages do I have?'])
        ->assertOk();

    Http::assertSent(fn (Request $request): bool => ! str_contains($request->data()['systemInstruction']['parts'][0]['text'], $otherOrder->number));
});

test('a guest is told that nobody is signed in and no purchases are sent to Gemini', function () {
    fakeGeminiReply('Please sign in to see your packages.');
    $order = customerOrder(User::factory()->create());

    $this->postJson(route('chatbot.message'), ['message' => 'Which package do I have?'])
        ->assertOk();

    Http::assertSent(function (Request $request) use ($order): bool {
        $prompt = $request->data()['systemInstruction']['parts'][0]['text'];

        return str_contains($prompt, 'nobody is signed in')
            && ! str_contains($prompt, $order->number);
    });
});

test('an order that has not been paid for yet is not sent to Gemini', function () {
    fakeGeminiReply('You have no packages yet.');
    $user = User::factory()->create();
    $pendingOrder = customerOrder($user, 'pending');

    $this->actingAs($user)
        ->postJson(route('chatbot.message'), ['message' => 'Which package do I have?'])
        ->assertOk();

    Http::assertSent(fn (Request $request): bool => ! str_contains($request->data()['systemInstruction']['parts'][0]['text'], $pendingOrder->number));
});

test('the streamed chat also uses the signed-in customer\'s purchases', function () {
    config(['services.gemini.key' => 'test-key']);
    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response(
            'data: '.json_encode(['candidates' => [['content' => ['parts' => [['text' => 'You are on Instagram Marketing.']]]]]])."\r\n\r\n",
            200,
            ['Content-Type' => 'text/event-stream'],
        ),
    ]);
    $user = User::factory()->create();
    customerSubscription($user, customerOrder($user));

    $response = $this->actingAs($user)
        ->postJson(route('chatbot.message'), ['message' => 'Which packages am I on?'], ['Accept' => 'application/json, application/x-ndjson']);

    expect(trim($response->streamedContent()))->toContain('"done":true');

    Http::assertSent(fn (Request $request): bool => str_contains($request->data()['systemInstruction']['parts'][0]['text'], 'Instagram Marketing | Status: Active'));
});
