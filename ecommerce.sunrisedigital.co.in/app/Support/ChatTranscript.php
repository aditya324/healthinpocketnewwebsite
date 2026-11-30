<?php

namespace App\Support;

use App\Models\ChatbotConversation;
use App\Models\User;
use Illuminate\Support\Str;
use Throwable;

class ChatTranscript
{
    /**
     * Keeps the visitor's question and the assistant's reply for the team.
     * A bad save never blocks the reply the visitor is waiting on.
     */
    public function record(mixed $customer, ?string $conversation, string $question, string $reply): void
    {
        $key = $this->key($conversation);

        if ($key === null || trim($question) === '' || trim($reply) === '') {
            return;
        }

        try {
            $user = $customer instanceof User ? $customer : null;
            $thread = ChatbotConversation::query()->firstOrCreate(
                ['key' => $key],
                ['user_id' => $user?->id],
            );

            if ($thread->user_id === null && $user !== null) {
                $thread->update(['user_id' => $user->id]);
            }

            $thread->messages()->create([
                'role' => 'user',
                'body' => Str::limit(trim($question), 2000, ''),
            ]);
            $thread->messages()->create([
                'role' => 'assistant',
                'body' => Str::limit(trim($reply), 8000, ''),
            ]);
            $thread->touch();
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    private function key(?string $conversation): ?string
    {
        if ($conversation === null || preg_match('/^[A-Za-z0-9-]{8,64}$/', $conversation) !== 1) {
            return null;
        }

        return $conversation;
    }
}
