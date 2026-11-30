<?php

namespace App\Http\Controllers;

use App\Exceptions\ChatbotLimitReached;
use App\Http\Requests\ChatMessageRequest;
use App\Models\ChatbotEvent;
use App\Models\User;
use App\Support\ChatbotPresentation;
use App\Support\ChatbotUsageLimit;
use App\Support\ChatTranscript;
use App\Support\StoreChatbot;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ChatbotController extends Controller
{
    /**
     * Answers with newline-delimited JSON when the browser asks for it
     * (one {"delta": "..."} line per piece, then {"done": true} or
     * {"error": true}), and with a single JSON reply otherwise. A visitor who
     * reaches a limit gets {"limit": true, "reply": "..."} instead.
     */
    public function __invoke(
        ChatMessageRequest $request,
        StoreChatbot $chatbot,
        ChatbotUsageLimit $usageLimit,
        ChatbotPresentation $presentation,
        ChatTranscript $transcript,
    ): JsonResponse|StreamedResponse {
        $history = $request->validated('history', []);
        $message = $request->string('message')->toString();
        $page = $request->validated('context');
        $customer = $this->customer($request);
        $conversation = $request->validated('conversation') ?: 'default';
        $visitor = $customer !== null ? 'user:'.$customer->id : 'ip:'.$request->ip();
        $streaming = str_contains((string) $request->header('Accept'), 'application/x-ndjson');

        if ($usageLimit->sessionIsFull($request->session(), $conversation)) {
            $transcript->record($customer, $request->validated('conversation'), $message, ChatbotUsageLimit::SESSION_REPLY);

            return $this->limitReached(ChatbotUsageLimit::SESSION_REPLY, $streaming);
        }

        $usageLimit->countSessionMessage($request->session(), $conversation);

        if ($streaming) {
            return response()->stream(function () use ($chatbot, $presentation, $transcript, $history, $message, $page, $customer, $visitor, $request) {
                $reply = '';

                try {
                    foreach ($chatbot->stream($history, $message, $page, $customer, $visitor) as $piece) {
                        $reply .= $piece;

                        yield json_encode(['delta' => $piece])."\n";
                    }
                } catch (ChatbotLimitReached $limit) {
                    $transcript->record($customer, $request->validated('conversation'), $message, $limit->reply);

                    yield json_encode(['limit' => true, 'reply' => $limit->reply])."\n";

                    return;
                }

                $this->record($message, $page, $reply !== '');

                if ($reply === '') {
                    yield json_encode(['error' => true])."\n";

                    return;
                }

                $transcript->record($customer, $request->validated('conversation'), $message, $reply);

                yield json_encode(['done' => true] + $presentation->forReply($message, $reply))."\n";
            }, 200, ['Content-Type' => 'application/x-ndjson', 'Cache-Control' => 'no-cache']);
        }

        try {
            $reply = $chatbot->reply($history, $message, $page, $customer, $visitor);
        } catch (ChatbotLimitReached $limit) {
            $transcript->record($customer, $request->validated('conversation'), $message, $limit->reply);

            return $this->limitReached($limit->reply, false);
        }

        $this->record($message, $page, $reply !== null);

        if ($reply === null) {
            $transcript->record($customer, $request->validated('conversation'), $message, StoreChatbot::FALLBACK_REPLY);

            return response()->json(['reply' => StoreChatbot::FALLBACK_REPLY] + $presentation->forReply($message, StoreChatbot::FALLBACK_REPLY), 503);
        }

        $transcript->record($customer, $request->validated('conversation'), $message, $reply);

        return response()->json(['reply' => $reply] + $presentation->forReply($message, $reply));
    }

    private function limitReached(string $reply, bool $streaming): JsonResponse|StreamedResponse
    {
        if ($streaming) {
            return response()->stream(function () use ($reply) {
                yield json_encode(['limit' => true, 'reply' => $reply])."\n";
            }, 200, ['Content-Type' => 'application/x-ndjson', 'Cache-Control' => 'no-cache']);
        }

        return response()->json(['limit' => true, 'reply' => $reply], 429);
    }

    /**
     * The signed-in storefront customer, or null for guests. The browser never
     * sends a customer ID, so the chat can only ever read the current customer's purchases.
     */
    private function customer(ChatMessageRequest $request): ?User
    {
        $user = $request->user();

        return $user instanceof User ? $user : null;
    }

    /**
     * @param  array{type: string, slug: string}|null  $page
     */
    private function record(string $message, ?array $page, bool $answered): void
    {
        ChatbotEvent::query()->create([
            'type' => $answered ? 'answered' : 'unanswered',
            'question' => Str::limit($message, 300, ''),
            'page_type' => $page['type'] ?? null,
        ]);
    }
}
