<?php

namespace App\Http\Controllers;

use App\Http\Requests\ChatFeedbackRequest;
use App\Models\ChatbotEvent;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

class ChatFeedbackController extends Controller
{
    /**
     * A thumbs-down keeps the question so the team can teach a better answer.
     * A thumbs-up is only a count.
     */
    public function __invoke(ChatFeedbackRequest $request): JsonResponse
    {
        $helpful = $request->boolean('helpful');

        ChatbotEvent::query()->create([
            'type' => $helpful ? 'helpful' : 'unhelpful',
            'question' => $helpful ? null : Str::limit($request->string('question')->toString(), 300, ''),
        ]);

        return response()->json(['saved' => true]);
    }
}
