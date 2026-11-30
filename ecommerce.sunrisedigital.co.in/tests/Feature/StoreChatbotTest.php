<?php

use App\Models\Service;
use App\Support\StoreChatbot;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;

uses(RefreshDatabase::class);

test('the chatbot answers from the catalog and sends the visitor message to Gemini', function () {
    config(['services.gemini.key' => 'test-key']);
    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [['content' => ['parts' => [['text' => 'The Growth Marketing Partner is ₹35,000/month.']]]]],
        ]),
    ]);

    $this->postJson(route('chatbot.message'), ['message' => 'What is included with the Growth Marketing Partner?'])
        ->assertOk()
        ->assertJsonPath('reply', 'The Growth Marketing Partner is ₹35,000/month.');

    Http::assertSent(function (Request $request): bool {
        $data = $request->data();

        return str_contains($request->url(), 'models/'.config('services.gemini.model').':generateContent')
            && $request->hasHeader('x-goog-api-key', 'test-key')
            && ($data['generationConfig']['thinkingConfig']['thinkingLevel'] ?? null) === 'low'
            && str_contains($data['systemInstruction']['parts'][0]['text'], '- Growth Marketing Partner | Category: Social Media | Price: ₹35,000/month')
            && $data['contents'][0]['parts'][0]['text'] === 'What is included with the Growth Marketing Partner?';
    });
});

test('the catalog leaves out services hidden from the store', function () {
    config(['services.gemini.key' => 'test-key']);
    Service::query()->where('slug', 'whatsapp-marketing')->update(['is_active' => false]);
    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [['content' => ['parts' => [['text' => 'Here is what we offer.']]]]],
        ]),
    ]);

    $this->postJson(route('chatbot.message'), ['message' => 'What marketing work do you do?'])->assertOk();

    Http::assertSent(function (Request $request): bool {
        $prompt = $request->data()['systemInstruction']['parts'][0]['text'];

        return str_contains($prompt, 'Instagram Marketing')
            && ! str_contains($prompt, 'WhatsApp Marketing');
    });
});

test('earlier turns are sent to Gemini as model replies', function () {
    config(['services.gemini.key' => 'test-key']);
    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [['content' => ['parts' => [['text' => 'It includes monthly reporting.']]]]],
        ]),
    ]);

    $this->postJson(route('chatbot.message'), [
        'message' => 'Tell me more',
        'history' => [
            ['role' => 'user', 'content' => 'Hi'],
            ['role' => 'assistant', 'content' => 'Hello, how can I help?'],
        ],
    ])->assertOk();

    Http::assertSent(function (Request $request): bool {
        $contents = $request->data()['contents'];

        return count($contents) === 3
            && $contents[0]['role'] === 'user'
            && $contents[1]['role'] === 'model'
            && $contents[1]['parts'][0]['text'] === 'Hello, how can I help?'
            && $contents[2]['parts'][0]['text'] === 'Tell me more';
    });
});

test('the reply leaves out the model thoughts', function () {
    config(['services.gemini.key' => 'test-key']);
    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [['content' => ['parts' => [
                ['text' => 'Checking the catalog first.', 'thought' => true],
                ['text' => 'Visible answer.'],
            ]]]],
        ]),
    ]);

    $this->postJson(route('chatbot.message'), ['message' => 'Hello'])
        ->assertOk()
        ->assertJsonPath('reply', 'Visible answer.');
});

test('pricing questions are answered from the catalog without calling Gemini', function () {
    config(['services.gemini.key' => null]);
    Service::query()->where('slug', 'whatsapp-marketing')->update(['is_active' => false]);
    Http::fake();

    $response = $this->postJson(route('chatbot.message'), ['message' => 'share me the pricing'])
        ->assertOk();

    expect($response->json('reply'))
        ->toContain('[Growth Marketing Partner]('.route('services.show', 'growth-marketing-partner').')')
        ->toContain('₹35,000/month')
        ->not->toContain('WhatsApp Marketing');

    Http::assertNothingSent();
});

test('a question about the process that mentions a package goes to Gemini instead of the price list', function () {
    config(['services.gemini.key' => 'test-key']);
    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [['content' => ['parts' => [['text' => 'After payment your order is placed and an invoice is emailed.']]]]],
        ]),
    ]);

    $this->postJson(route('chatbot.message'), ['message' => 'what happens after we purchase a package'])
        ->assertOk()
        ->assertJsonPath('reply', 'After payment your order is placed and an invoice is emailed.');

    Http::assertSentCount(1);
});

test('asking to see the packages is answered from the catalog without calling Gemini', function () {
    config(['services.gemini.key' => null]);
    Http::fake();

    $response = $this->postJson(route('chatbot.message'), ['message' => 'what packages do you have'])
        ->assertOk();

    expect($response->json('reply'))->toContain('[Growth Marketing Partner]('.route('services.show', 'growth-marketing-partner').')');

    Http::assertNothingSent();
});

test('a long pasted passage that mentions packages goes to Gemini instead of the price list', function () {
    config(['services.gemini.key' => 'test-key']);
    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [['content' => ['parts' => [['text' => 'I can only help with Sunrise Digital services.']]]]],
        ]),
    ]);
    $passage = 'Many desktop publishing packages and web page editors now use Lorem Ipsum as their default model text, and a search for lorem ipsum will uncover many web sites still in their infancy.';

    $this->postJson(route('chatbot.message'), ['message' => $passage])
        ->assertOk()
        ->assertJsonPath('reply', 'I can only help with Sunrise Digital services.');

    Http::assertSentCount(1);
});

test('a visitor message longer than 300 characters is rejected', function () {
    config(['services.gemini.key' => 'test-key']);
    Http::fake();

    $this->postJson(route('chatbot.message'), ['message' => str_repeat('a', 301)])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('message');

    Http::assertNothingSent();
});

test('the chatbot returns the fallback reply when Gemini fails', function () {
    config(['services.gemini.key' => 'test-key']);
    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response(['error' => ['message' => 'Quota exceeded']], 429),
    ]);

    $this->postJson(route('chatbot.message'), ['message' => 'Hello'])
        ->assertStatus(503)
        ->assertJsonPath('reply', StoreChatbot::FALLBACK_REPLY);
});

test('the chatbot retries when Gemini is temporarily overloaded', function () {
    config(['services.gemini.key' => 'test-key']);
    Sleep::fake();
    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::sequence()
            ->push(['error' => ['message' => 'The model is overloaded.']], 503)
            ->push(['candidates' => [['content' => ['parts' => [['text' => 'Here to help.']]]]]]),
    ]);

    $this->postJson(route('chatbot.message'), ['message' => 'Hello'])
        ->assertOk()
        ->assertJsonPath('reply', 'Here to help.');

    Http::assertSentCount(2);
});

test('the chatbot does not call Gemini without an API key', function () {
    config(['services.gemini.key' => null]);
    Http::fake();

    $this->postJson(route('chatbot.message'), ['message' => 'Hello'])
        ->assertStatus(503)
        ->assertJsonPath('reply', StoreChatbot::FALLBACK_REPLY);

    Http::assertNothingSent();
});

test('a visitor message is required', function () {
    config(['services.gemini.key' => 'test-key']);
    Http::fake();

    $this->postJson(route('chatbot.message'), ['message' => '   '])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('message');

    Http::assertNothingSent();
});

test('the chatbot streams the reply as newline-delimited JSON pieces', function () {
    config(['services.gemini.key' => 'test-key']);
    $event = fn (array $parts): string => 'data: '.json_encode(['candidates' => [['content' => ['parts' => $parts]]]])."\r\n\r\n";
    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response(
            $event([['text' => 'Planning the answer.', 'thought' => true]])
                .$event([['text' => 'The Growth Marketing ']])
                .$event([['text' => 'Partner is ₹35,000/month.']]),
            200,
            ['Content-Type' => 'text/event-stream'],
        ),
    ]);

    $response = $this->postJson(route('chatbot.message'), ['message' => 'Tell me about the Growth Marketing Partner'], ['Accept' => 'application/json, application/x-ndjson']);

    $lines = collect(explode("\n", trim($response->streamedContent())))->map(fn (string $line): array => json_decode($line, true));

    expect($lines[0])->toBe(['delta' => 'The Growth Marketing '])
        ->and($lines[1])->toBe(['delta' => 'Partner is ₹35,000/month.'])
        ->and($lines[2]['done'])->toBeTrue()
        ->and($lines[2]['cards'])->toBeArray()
        ->and($lines[2]['followups'])->not->toBeEmpty();

    Http::assertSent(fn (Request $request): bool => str_contains($request->url(), ':streamGenerateContent?alt=sse'));
});

test('the streamed reply reports an error when Gemini fails', function () {
    config(['services.gemini.key' => 'test-key']);
    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response(['error' => ['message' => 'Quota exceeded']], 429),
    ]);

    $response = $this->postJson(route('chatbot.message'), ['message' => 'Hello'], ['Accept' => 'application/json, application/x-ndjson']);

    expect(json_decode(trim($response->streamedContent()), true))->toBe(['error' => true]);
});

test('a streamed pricing question is answered from the catalog without calling Gemini', function () {
    config(['services.gemini.key' => null]);
    Http::fake();

    $response = $this->postJson(route('chatbot.message'), ['message' => 'share me the pricing'], ['Accept' => 'application/json, application/x-ndjson']);

    $lines = collect(explode("\n", trim($response->streamedContent())))->map(fn (string $line): array => json_decode($line, true));

    expect($lines)->toHaveCount(2)
        ->and($lines[0]['delta'])->toContain('₹35,000/month')
        ->and($lines[1]['done'])->toBeTrue()
        ->and($lines[1]['followups'])->not->toBeEmpty();

    Http::assertNothingSent();
});

test('the page the visitor is viewing is passed to Gemini', function () {
    config(['services.gemini.key' => 'test-key']);
    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [['content' => ['parts' => [['text' => 'It covers social media management.']]]]],
        ]),
    ]);

    $this->postJson(route('chatbot.message'), [
        'message' => 'What is included in this service?',
        'context' => ['type' => 'service', 'slug' => 'growth-marketing-partner'],
    ])->assertOk();

    Http::assertSent(function (Request $request): bool {
        $prompt = $request->data()['systemInstruction']['parts'][0]['text'];

        return str_contains($prompt, 'CURRENT PAGE: the visitor is viewing the service page for "Growth Marketing Partner"')
            && str_contains($prompt, route('services.show', 'growth-marketing-partner'));
    });
});

test('a page the visitor cannot see is not passed to Gemini', function () {
    config(['services.gemini.key' => 'test-key']);
    Service::query()->where('slug', 'whatsapp-marketing')->update(['is_active' => false]);
    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [['content' => ['parts' => [['text' => 'Happy to help.']]]]],
        ]),
    ]);

    $this->postJson(route('chatbot.message'), [
        'message' => 'What is included in this service?',
        'context' => ['type' => 'service', 'slug' => 'whatsapp-marketing'],
    ])->assertOk();

    Http::assertSent(fn (Request $request): bool => ! str_contains($request->data()['systemInstruction']['parts'][0]['text'], 'CURRENT PAGE'));
});

test('an unknown page type is rejected', function () {
    config(['services.gemini.key' => 'test-key']);
    Http::fake();

    $this->postJson(route('chatbot.message'), [
        'message' => 'Hello',
        'context' => ['type' => 'checkout', 'slug' => 'anything'],
    ])->assertUnprocessable()->assertJsonValidationErrors('context.type');

    Http::assertNothingSent();
});

test('the support form can be prefilled from the chat summary', function () {
    $this->get(route('support', ['message' => 'My questions: pricing']))
        ->assertOk()
        ->assertSee('My questions: pricing');
});

test('the chatbot on a service page greets the visitor by service name and sends the page context', function () {
    $service = Service::query()->where('slug', 'growth-marketing-partner')->firstOrFail();

    $this->get(route('services.show', $service))
        ->assertOk()
        ->assertSee('I see you are looking at '.$service->name, false)
        ->assertSee('data-chatbot-context=', false)
        ->assertSee('growth-marketing-partner', false);
});

test('a question about which package suits a business is answered by Gemini, not the price list', function () {
    config(['services.gemini.key' => 'test-key']);
    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [['content' => ['parts' => [['text' => 'The Growth Marketing Partner suits a growing startup.']]]]],
        ]),
    ]);

    $this->postJson(route('chatbot.message'), ['message' => 'Which package suits a startup?'])
        ->assertOk()
        ->assertJsonPath('reply', 'The Growth Marketing Partner suits a growing startup.');

    Http::assertSentCount(1);
});

test('a question about what is included in the packages is answered by Gemini, not the price list', function () {
    config(['services.gemini.key' => 'test-key']);
    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [['content' => ['parts' => [['text' => 'Each package includes monthly reporting.']]]]],
        ]),
    ]);

    $this->postJson(route('chatbot.message'), ['message' => 'what is included in the packages?'])
        ->assertOk()
        ->assertJsonPath('reply', 'Each package includes monthly reporting.');

    Http::assertSentCount(1);
});

test('the price of one named service is answered by Gemini, not the full price list', function () {
    config(['services.gemini.key' => 'test-key']);
    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [['content' => ['parts' => [['text' => 'The Growth Marketing Partner is ₹35,000/month.']]]]],
        ]),
    ]);

    $this->postJson(route('chatbot.message'), ['message' => 'how much does the growth marketing partner cost?'])
        ->assertOk()
        ->assertJsonPath('reply', 'The Growth Marketing Partner is ₹35,000/month.');

    Http::assertSentCount(1);
});

test('plain requests for the price list are still answered from the catalog', function (string $message) {
    config(['services.gemini.key' => null]);
    Http::fake();

    $this->postJson(route('chatbot.message'), ['message' => $message])
        ->assertOk()
        ->assertJsonPath('reply', fn (string $reply): bool => str_contains($reply, 'Happy to help! Here are our current packages and prices:'));

    Http::assertNothingSent();
})->with([
    'share me the pricing',
    'Show me pricing',
    'what packages do you have',
    'How much?',
    'pricing?',
]);
