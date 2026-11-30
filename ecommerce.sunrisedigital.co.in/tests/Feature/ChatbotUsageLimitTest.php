<?php

use App\Models\ChatbotEvent;
use App\Models\User;
use App\Support\ChatbotUsageLimit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

function fakeChatbotGemini(string $text): void
{
    config(['services.gemini.key' => 'test-key']);
    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [['content' => ['parts' => [['text' => $text]]]]],
        ]),
    ]);
}

function useUpDailyRepliesFor(string $visitor): void
{
    $usageLimit = app(ChatbotUsageLimit::class);

    foreach (range(1, ChatbotUsageLimit::VISITOR_DAILY_REPLIES) as $reply) {
        $usageLimit->reserveGeminiReply($visitor);
    }
}

test('a guest is stopped after the daily allowance of Gemini replies, with a friendly limit message', function () {
    fakeChatbotGemini('Hello there.');
    useUpDailyRepliesFor('ip:127.0.0.1');

    $this->postJson(route('chatbot.message'), ['message' => 'What is included in the Growth Marketing Partner?'])
        ->assertStatus(429)
        ->assertJsonPath('limit', true)
        ->assertJsonPath('reply', ChatbotUsageLimit::DAILY_REPLY);

    Http::assertNothingSent();
    expect(ChatbotEvent::query()->count())->toBe(0);
});

test('catalog answers keep working after the daily allowance is used up', function () {
    config(['services.gemini.key' => null]);
    useUpDailyRepliesFor('ip:127.0.0.1');

    $this->postJson(route('chatbot.message'), ['message' => 'share me the pricing'])
        ->assertOk()
        ->assertJsonPath('reply', fn (string $reply): bool => str_contains($reply, 'Happy to help! Here are our current packages and prices:'));
});

test('a signed-in customer has their own daily allowance, separate from a guest on the same network', function () {
    fakeChatbotGemini('Here is an answer.');
    useUpDailyRepliesFor('ip:127.0.0.1');
    $customer = User::factory()->create();

    $this->actingAs($customer)
        ->postJson(route('chatbot.message'), ['message' => 'What is included in the Growth Marketing Partner?'])
        ->assertOk()
        ->assertJsonPath('reply', 'Here is an answer.');
});

test('the site-wide daily allowance stops Gemini replies for every visitor', function () {
    fakeChatbotGemini('Hello there.');
    $usageLimit = app(ChatbotUsageLimit::class);

    foreach (range(1, ChatbotUsageLimit::SITE_DAILY_REPLIES) as $number) {
        $usageLimit->reserveGeminiReply('ip:203.0.113.'.$number);
    }

    $this->postJson(route('chatbot.message'), ['message' => 'What is included in the Growth Marketing Partner?'])
        ->assertStatus(429)
        ->assertJsonPath('reply', ChatbotUsageLimit::DAILY_REPLY);

    Http::assertNothingSent();
});

test('the daily allowance starts again the next day', function () {
    fakeChatbotGemini('Here is an answer.');
    useUpDailyRepliesFor('ip:127.0.0.1');

    $this->travel(25)->hours();

    $this->postJson(route('chatbot.message'), ['message' => 'What is included in the Growth Marketing Partner?'])
        ->assertOk()
        ->assertJsonPath('reply', 'Here is an answer.');
});

test('each message counts toward the chat session limit', function () {
    config(['services.gemini.key' => null]);
    $this->withSession([
        ChatbotUsageLimit::SESSION_KEY => ['conversation' => 'chat-1', 'count' => ChatbotUsageLimit::SESSION_MESSAGES - 1],
    ]);

    $this->postJson(route('chatbot.message'), ['message' => 'share me the pricing', 'conversation' => 'chat-1'])
        ->assertOk();

    $this->postJson(route('chatbot.message'), ['message' => 'share me the pricing', 'conversation' => 'chat-1'])
        ->assertStatus(429)
        ->assertJsonPath('reply', ChatbotUsageLimit::SESSION_REPLY);
});

test('a new chat starts a new session count', function () {
    fakeChatbotGemini('Hello again.');
    $this->withSession([
        ChatbotUsageLimit::SESSION_KEY => ['conversation' => 'chat-1', 'count' => ChatbotUsageLimit::SESSION_MESSAGES],
    ]);

    $this->postJson(route('chatbot.message'), ['message' => 'Hello', 'conversation' => 'chat-2'])
        ->assertOk()
        ->assertJsonPath('reply', 'Hello again.');
});

test('the limit reply is streamed as a single line when the browser asks for a stream', function () {
    fakeChatbotGemini('Hello there.');
    useUpDailyRepliesFor('ip:127.0.0.1');

    $response = $this->postJson(route('chatbot.message'), ['message' => 'Hello'], ['Accept' => 'application/json, application/x-ndjson']);

    expect(json_decode(trim($response->streamedContent()), true))
        ->toBe(['limit' => true, 'reply' => ChatbotUsageLimit::DAILY_REPLY]);

    Http::assertNothingSent();
});
