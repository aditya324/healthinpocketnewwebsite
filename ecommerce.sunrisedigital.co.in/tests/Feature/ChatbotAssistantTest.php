<?php

use App\Models\Admin;
use App\Models\ChatbotAnswer;
use App\Models\ChatbotEvent;
use App\Models\Service;
use App\Models\SupportMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['services.gemini.key' => 'test-key']);
});

test('the policy pages are given to Gemini so refund questions use the written policy', function () {
    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [['content' => ['parts' => [['text' => 'Refunds are handled through Razorpay.']]]]],
        ]),
    ]);

    $this->postJson(route('chatbot.message'), ['message' => 'Can I get a refund?'])->assertOk();

    Http::assertSent(function (Request $request): bool {
        $prompt = $request->data()['systemInstruction']['parts'][0]['text'];

        return str_contains($prompt, 'STORE POLICIES')
            && str_contains($prompt, 'Refunds are available within 30 days of the purchase date.');
    });
});

test('answers the store team wrote are given to Gemini, and switched-off answers are not', function () {
    ChatbotAnswer::factory()->create([
        'question' => 'Do you give a GST invoice?',
        'answer' => 'Yes, every placed order gets a GST invoice by email.',
    ]);
    ChatbotAnswer::factory()->inactive()->create([
        'question' => 'Do you do podcasts?',
        'answer' => 'This answer is switched off.',
    ]);
    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [['content' => ['parts' => [['text' => 'Yes, we do.']]]]],
        ]),
    ]);

    $this->postJson(route('chatbot.message'), ['message' => 'Will I get a GST invoice?'])->assertOk();

    Http::assertSent(function (Request $request): bool {
        $prompt = $request->data()['systemInstruction']['parts'][0]['text'];

        return str_contains($prompt, 'Q: Do you give a GST invoice?')
            && str_contains($prompt, 'A: Yes, every placed order gets a GST invoice by email.')
            && ! str_contains($prompt, 'This answer is switched off.');
    });
});

test('a service on deal shows its deal in the catalog the bot reads', function () {
    Service::query()->where('slug', 'growth-marketing-partner')->update([
        'is_deal' => true,
        'deal_ends_at' => now()->addDays(5),
    ]);
    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [['content' => ['parts' => [['text' => 'It is on offer right now.']]]]],
        ]),
    ]);

    $this->postJson(route('chatbot.message'), ['message' => 'Is the Growth Marketing Partner on offer?'])->assertOk();

    Http::assertSent(fn (Request $request): bool => str_contains($request->data()['systemInstruction']['parts'][0]['text'], 'On deal until'));
});

test('an answered message is logged as answered', function () {
    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [['content' => ['parts' => [['text' => 'Happy to help.']]]]],
        ]),
    ]);

    $this->postJson(route('chatbot.message'), ['message' => 'What is included with the Growth Marketing Partner?'])->assertOk();

    $this->assertDatabaseHas('chatbot_events', [
        'type' => 'answered',
        'question' => 'What is included with the Growth Marketing Partner?',
    ]);
});

test('a message the bot cannot answer is logged as unanswered', function () {
    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response(['error' => ['message' => 'Quota exceeded']], 429),
    ]);

    $this->postJson(route('chatbot.message'), ['message' => 'Do you do podcast production?'])->assertStatus(503);

    $this->assertDatabaseHas('chatbot_events', [
        'type' => 'unanswered',
        'question' => 'Do you do podcast production?',
    ]);
});

test('a visitor can leave their details for the team with consent', function () {
    $this->postJson(route('chatbot.lead'), [
        'name' => 'Asha',
        'email' => 'asha@example.com',
        'consent' => true,
        'summary' => 'I was chatting about the Growth Marketing Partner.',
    ])->assertOk()->assertJsonPath('saved', true);

    $message = SupportMessage::query()->where('email', 'asha@example.com')->firstOrFail();

    expect($message->name)->toBe('Asha')
        ->and($message->body)->toContain('Sent from the website assistant.')
        ->and($message->body)->toContain('Growth Marketing Partner');

    $this->assertDatabaseHas('chatbot_events', ['type' => 'lead']);
});

test('details are not saved without consent', function () {
    $this->postJson(route('chatbot.lead'), [
        'name' => 'Asha',
        'email' => 'asha@example.com',
        'consent' => false,
        'summary' => 'Hello',
    ])->assertUnprocessable()->assertJsonValidationErrors('consent');

    expect(SupportMessage::query()->count())->toBe(0);
});

test('choosing a team handoff option is counted', function () {
    $this->postJson(route('chatbot.event'), ['type' => 'handoff'])->assertNoContent();

    $this->assertDatabaseHas('chatbot_events', ['type' => 'handoff']);
});

test('an unknown handoff type is rejected', function () {
    $this->postJson(route('chatbot.event'), ['type' => 'something-else'])->assertUnprocessable();

    expect(ChatbotEvent::query()->count())->toBe(0);
});

test('the admin dashboard shows the questions the bot missed and the answer rate', function () {
    $admin = Admin::factory()->create();
    ChatbotEvent::factory()->type('unanswered')->create(['question' => 'Do you do SEO audits?']);
    ChatbotEvent::factory()->type('unanswered')->create(['question' => 'do you do seo audits?']);
    ChatbotEvent::factory()->type('answered')->count(2)->create();

    $this->actingAs($admin, 'admin')
        ->get(route('admin.chatbot.index'))
        ->assertOk()
        ->assertSee('Do you do SEO audits?')
        ->assertSee('Teach an answer')
        ->assertSee('50%');
});

test('guests cannot open the assistant dashboard', function () {
    $this->get(route('admin.chatbot.index'))->assertRedirect(route('admin.login'));
});

test('an admin can teach the assistant an answer', function () {
    $admin = Admin::factory()->create();

    $this->actingAs($admin, 'admin')
        ->post(route('admin.chatbot.answers.store'), [
            'question' => 'Do you offer refunds on packages?',
            'answer' => 'Packages can be refunded as the refund policy describes.',
            'is_active' => '1',
        ])
        ->assertRedirect(route('admin.chatbot.answers.index'))
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('chatbot_answers', [
        'question' => 'Do you offer refunds on packages?',
        'is_active' => true,
    ]);
});

test('a taught answer can be switched off without deleting it', function () {
    $admin = Admin::factory()->create();
    $answer = ChatbotAnswer::factory()->create();

    $this->actingAs($admin, 'admin')
        ->put(route('admin.chatbot.answers.update', $answer), [
            'question' => $answer->question,
            'answer' => $answer->answer,
        ])
        ->assertRedirect(route('admin.chatbot.answers.index'));

    expect($answer->fresh()->is_active)->toBeFalse();
});

test('the teach form is filled in from a question the bot missed', function () {
    $admin = Admin::factory()->create();

    $this->actingAs($admin, 'admin')
        ->get(route('admin.chatbot.answers.create', ['question' => 'Do you do SEO audits?']))
        ->assertOk()
        ->assertSee('value="Do you do SEO audits?"', false);
});

test('the quote form is filled in with the chat summary', function () {
    $service = Service::query()->where('slug', 'growth-marketing-partner')->firstOrFail();

    $this->actingAs(User::factory()->create())
        ->get(route('quotes.create', ['service' => $service, 'message' => 'My questions: pricing']))
        ->assertOk()
        ->assertSee('My questions: pricing');
});

test('a service page gives the chatbot its quote link', function () {
    $service = Service::query()->where('slug', 'growth-marketing-partner')->firstOrFail();

    $this->get(route('services.show', $service))
        ->assertOk()
        ->assertSee('data-chatbot-quote="'.route('quotes.create', $service).'"', false);
});
