<?php

use App\Mail\ChatbotCapacityMail;
use App\Mail\SupportReceivedMail;
use App\Models\Admin;
use App\Models\Category;
use App\Models\ChatbotConversation;
use App\Models\ChatbotEvent;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Service;
use App\Models\SupportMessage;
use App\Models\User;
use App\Support\ChatbotUsageLimit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

test('a hindi question is answered in hindi', function () {
    config(['services.gemini.key' => 'test-key']);
    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [['content' => ['parts' => [['text' => 'ग्रोथ मार्केटिंग पार्टनर में रिपोर्टिंग शामिल है।']]]]],
        ]),
    ]);

    $this->postJson(route('chatbot.message'), ['message' => 'ग्रोथ पैकेज में क्या शामिल है?'])->assertOk();

    Http::assertSent(function (Request $request): bool {
        return str_contains($request->data()['systemInstruction']['parts'][0]['text'], 'Reply entirely in Hindi');
    });
});

test('a hinglish question is answered in hinglish', function () {
    config(['services.gemini.key' => 'test-key']);
    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [['content' => ['parts' => [['text' => 'Growth package mein reporting included hai.']]]]],
        ]),
    ]);

    $this->postJson(route('chatbot.message'), ['message' => 'growth package mein kya included hai'])->assertOk();

    Http::assertSent(function (Request $request): bool {
        return str_contains($request->data()['systemInstruction']['parts'][0]['text'], 'Reply in Hinglish');
    });
});

test('a short hindi price question is answered from the catalog in hindi', function () {
    config(['services.gemini.key' => null]);
    Http::fake();

    $this->postJson(route('chatbot.message'), ['message' => 'कीमतें बताओ'])
        ->assertOk()
        ->assertJsonPath('reply', fn (string $reply): bool => str_contains($reply, 'ज़रूर! ये रहे हमारे मौजूदा पैकेज और कीमतें:')
            && str_contains($reply, '₹35,000/month'));

    Http::assertNothingSent();
});

test('only a public coupon with uses left is mentioned with the price list', function () {
    config(['services.gemini.key' => null]);
    Http::fake();
    Coupon::query()->create([
        'code' => 'LAUNCH10',
        'type' => 'percent',
        'amount' => 10,
        'per_user_limit' => 1,
        'usage_limit' => 20,
        'is_active' => true,
        'is_public' => true,
    ]);
    Coupon::query()->create([
        'code' => 'SECRET10',
        'type' => 'percent',
        'amount' => 10,
        'per_user_limit' => 1,
        'usage_limit' => 20,
        'is_active' => true,
        'is_public' => false,
    ]);
    Coupon::query()->create([
        'code' => 'USEDUP',
        'type' => 'fixed',
        'amount' => 500,
        'per_user_limit' => 1,
        'usage_limit' => 0,
        'is_active' => true,
        'is_public' => true,
    ]);

    $reply = $this->postJson(route('chatbot.message'), ['message' => 'share me the pricing'])
        ->assertOk()
        ->json('reply');

    expect($reply)->toContain('LAUNCH10')->not->toContain('SECRET10')->not->toContain('USEDUP');
});

test('the model is told about a public coupon and not a private one', function () {
    config(['services.gemini.key' => 'test-key']);
    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [['content' => ['parts' => [['text' => 'You can use LAUNCH10 at checkout.']]]]],
        ]),
    ]);
    Coupon::query()->create([
        'code' => 'LAUNCH10',
        'type' => 'percent',
        'amount' => 10,
        'per_user_limit' => 1,
        'usage_limit' => 20,
        'is_active' => true,
        'is_public' => true,
    ]);
    Coupon::query()->create([
        'code' => 'SECRET10',
        'type' => 'percent',
        'amount' => 10,
        'per_user_limit' => 1,
        'usage_limit' => 20,
        'is_active' => true,
        'is_public' => false,
    ]);

    $this->postJson(route('chatbot.message'), ['message' => 'Is there a discount code?'])->assertOk();

    Http::assertSent(function (Request $request): bool {
        $prompt = $request->data()['systemInstruction']['parts'][0]['text'];

        return str_contains($prompt, 'LAUNCH10') && ! str_contains($prompt, 'SECRET10');
    });
});

test('a reply that names one service includes a card with a cart link', function () {
    config(['services.gemini.key' => 'test-key']);
    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [['content' => ['parts' => [['text' => 'The Growth Marketing Partner includes monthly reporting.']]]]],
        ]),
    ]);
    $service = Service::query()->where('slug', 'growth-marketing-partner')->firstOrFail();

    $response = $this->postJson(route('chatbot.message'), ['message' => 'What is included in the Growth Marketing Partner?'])
        ->assertOk();

    expect($response->json('cards.0.name'))->toBe('Growth Marketing Partner')
        ->and($response->json('cards.0.url'))->toBe(route('services.show', $service))
        ->and($response->json('cards.0.cart_url'))->toBe(route('cart.store', $service))
        ->and(collect($response->json('followups'))->pluck('action'))->toContain('compare');
});

test('adding a service from the assistant returns json and puts it in the cart', function () {
    $service = Service::query()->where('slug', 'instagram-marketing')->firstOrFail();

    $this->postJson(route('cart.store', $service))
        ->assertOk()
        ->assertJsonPath('added', true)
        ->assertJsonPath('message', $service->name.' added to your cart.');

    expect(session('cart'))->not->toBeEmpty();
});

test('adding a service the customer already bought returns 422', function () {
    $user = User::factory()->create();
    $service = Service::query()->where('slug', 'instagram-marketing')->firstOrFail();
    $order = Order::query()->create([
        'number' => 'SR-CHAT01',
        'user_id' => $user->id,
        'name' => $user->name,
        'email' => $user->email,
        'billing_address' => '12 Market Road',
        'status' => 'placed',
        'discount' => 0,
        'gst' => 0,
        'total' => 1000,
    ]);
    OrderItem::query()->create([
        'order_id' => $order->id,
        'service_id' => $service->id,
        'service_name' => $service->name,
        'duration_label' => 'Monthly',
        'months' => 1,
        'price' => 1000,
        'discount' => 0,
        'gst' => 0,
    ]);

    $this->actingAs($user)
        ->postJson(route('cart.store', $service))
        ->assertStatus(422)
        ->assertJsonPath('message', 'You already bought this service.');
});

test('the package finder recommends the monthly service that fits the budget', function () {
    $category = Category::query()->where('slug', 'social-media')->firstOrFail();
    Service::query()->where('slug', 'digital-presence-partner')->update([
        'category_id' => $category->id,
        'price' => 15000,
        'billing_type' => 'monthly',
        'is_active' => true,
        'is_listed' => true,
    ]);
    Service::query()
        ->where('category_id', $category->id)
        ->where('slug', '!=', 'digital-presence-partner')
        ->update(['price' => 80000]);

    $response = $this->postJson(route('chatbot.recommend'), [
        'category' => 'social-media',
        'billing' => 'monthly',
        'budget' => '10-25',
        'conversation' => 'finder-chat-1',
    ])->assertOk();

    expect($response->json('cards.0.name'))->toBe('Digital Presence Partner')
        ->and($response->json('reply'))->toContain('Digital Presence Partner')
        ->and($response->json('reply'))->not->toContain('Growth Marketing Partner');

    $this->assertDatabaseHas('chatbot_messages', [
        'role' => 'user',
        'body' => 'Help me choose a monthly package in '.$category->name.', budget up to ₹25,000.',
    ]);
});

test('the package finder says when the chosen category does not exist', function () {
    $this->postJson(route('chatbot.recommend'), [
        'category' => 'not-a-real-category',
        'billing' => 'monthly',
        'budget' => 'under-10',
    ])->assertOk()
        ->assertJsonPath('reply', fn (string $reply): bool => str_contains($reply, 'could not find a package'));
});

test('a recommend request without a budget returns 422', function () {
    $this->postJson(route('chatbot.recommend'), ['billing' => 'monthly'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('budget');
});

test('two packages can be compared from the catalog', function () {
    $response = $this->postJson(route('chatbot.compare'), [
        'left' => 'service:digital-presence-partner',
        'right' => 'service:growth-marketing-partner',
    ])->assertOk();

    expect($response->json('reply'))->toContain('Digital Presence Partner')
        ->and($response->json('reply'))->toContain('Growth Marketing Partner')
        ->and($response->json('cards'))->toHaveCount(2);
});

test('comparing a package with itself returns 422', function () {
    $this->postJson(route('chatbot.compare'), [
        'left' => 'service:growth-marketing-partner',
        'right' => 'service:growth-marketing-partner',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors('right');
});

test('comparing a package that is not listed returns 422', function () {
    $this->postJson(route('chatbot.compare'), [
        'left' => 'service:growth-marketing-partner',
        'right' => 'service:not-a-real-package',
    ])->assertStatus(422)
        ->assertJsonPath('message', 'Choose two packages from the list.');
});

test('the guide lists categories the visitor can choose from', function () {
    $this->getJson(route('chatbot.guide'))
        ->assertOk()
        ->assertJsonFragment(['slug' => 'social-media']);
});

test('a thumbs down keeps the question and a thumbs up is only counted', function () {
    $this->postJson(route('chatbot.feedback'), [
        'question' => 'Do you design logos?',
        'helpful' => false,
    ])->assertOk();

    $this->postJson(route('chatbot.feedback'), [
        'question' => 'Show me pricing',
        'helpful' => true,
    ])->assertOk();

    $this->assertDatabaseHas('chatbot_events', [
        'type' => 'unhelpful',
        'question' => 'Do you design logos?',
    ]);
    expect(ChatbotEvent::query()->where('type', 'helpful')->value('question'))->toBeNull();
});

test('feedback without a question returns 422', function () {
    $this->postJson(route('chatbot.feedback'), ['helpful' => false])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('question');

    expect(ChatbotEvent::query()->count())->toBe(0);
});

test('the admin dashboard lists replies visitors marked unhelpful', function () {
    $admin = Admin::factory()->create();
    ChatbotEvent::factory()->type('unhelpful')->create(['question' => 'Do you design logos?']);

    $this->actingAs($admin, 'admin')
        ->get(route('admin.chatbot.index'))
        ->assertOk()
        ->assertSee('Do you design logos?')
        ->assertSee('Replies visitors marked unhelpful')
        ->assertSee('Teach an answer');
});

test('a call request is saved for the team and counted', function () {
    Mail::fake();

    $this->postJson(route('chatbot.call'), [
        'name' => 'Asha Menon',
        'phone' => '9876543210',
        'email' => 'asha@example.com',
        'preferred_time' => 'Tomorrow after 4pm',
        'summary' => 'I was chatting about pricing.',
        'consent' => true,
    ])->assertOk();

    $message = SupportMessage::query()->first();

    expect($message)->not->toBeNull()
        ->and($message->body)->toContain('9876543210')
        ->and($message->body)->toContain('Tomorrow after 4pm');
    $this->assertDatabaseHas('chatbot_events', ['type' => 'call']);
    Mail::assertSent(SupportReceivedMail::class);
});

test('a call request without consent returns 422', function () {
    $this->postJson(route('chatbot.call'), [
        'name' => 'Asha Menon',
        'phone' => '9876543210',
        'email' => 'asha@example.com',
        'preferred_time' => 'Tomorrow after 4pm',
        'summary' => 'I was chatting about pricing.',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors('consent');

    expect(SupportMessage::query()->count())->toBe(0);
});

test('a chat is saved and an admin can read it', function () {
    config(['services.gemini.key' => null]);

    $this->postJson(route('chatbot.message'), [
        'message' => 'share me the pricing',
        'conversation' => 'chat-transcript-1',
    ])->assertOk();

    $conversation = ChatbotConversation::query()->where('key', 'chat-transcript-1')->firstOrFail();

    $this->actingAs(Admin::factory()->create(), 'admin')
        ->get(route('admin.chatbot.conversations.index'))
        ->assertOk()
        ->assertSee('share me the pricing')
        ->assertSee('Guest');

    $this->get(route('admin.chatbot.conversations.show', $conversation))
        ->assertOk()
        ->assertSee('Happy to help! Here are our current packages and prices:');
});

test('a guest cannot read saved chats', function () {
    $this->get(route('admin.chatbot.conversations.index'))
        ->assertRedirect(route('admin.login'));
});

test('a signed-in customer cannot read saved chats', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('admin.chatbot.conversations.index'))
        ->assertRedirect(route('admin.login'));
});

test('the team is emailed once when daily gemini replies pass 80 percent', function () {
    config(['mail.support.address' => 'team@example.com']);
    Mail::fake();
    $usage = app(ChatbotUsageLimit::class);

    foreach (range(1, ChatbotUsageLimit::alertThreshold() - 1) as $number) {
        $usage->reserveGeminiReply('visitor-'.$number);
    }

    Mail::assertNothingSent();

    $usage->reserveGeminiReply('visitor-threshold');

    Mail::assertSent(ChatbotCapacityMail::class, function (ChatbotCapacityMail $mail): bool {
        return $mail->used === ChatbotUsageLimit::alertThreshold()
            && $mail->limit === ChatbotUsageLimit::SITE_DAILY_REPLIES
            && $mail->hasTo('team@example.com');
    });

    $usage->reserveGeminiReply('visitor-after');

    Mail::assertSent(ChatbotCapacityMail::class, 1);
});

test('an admin can let the assistant share a coupon code', function () {
    $service = Service::query()->where('slug', 'instagram-marketing')->firstOrFail();

    $this->actingAs(Admin::factory()->create(), 'admin')
        ->post(route('admin.coupons.store'), [
            'code' => 'public10',
            'type' => 'percent',
            'amount' => 10,
            'per_user_limit' => 1,
            'usage_limit' => 10,
            'services' => [$service->id],
            'is_active' => '1',
            'is_public' => '1',
        ])
        ->assertRedirect(route('admin.coupons.index'))
        ->assertSessionHasNoErrors();

    expect(Coupon::query()->where('code', 'PUBLIC10')->firstOrFail()->is_public)->toBeTrue();
});

test('a service page offers to explain what is included', function () {
    $service = Service::query()->where('slug', 'growth-marketing-partner')->firstOrFail();

    $this->get(route('services.show', $service))
        ->assertOk()
        ->assertSee('Want me to explain what is included in '.$service->name.'?', false)
        ->assertSee('data-chatbot-recommend="'.route('chatbot.recommend').'"', false);

    $this->get(route('support'))
        ->assertOk()
        ->assertSee('data-chatbot-nudge=""', false);
});
