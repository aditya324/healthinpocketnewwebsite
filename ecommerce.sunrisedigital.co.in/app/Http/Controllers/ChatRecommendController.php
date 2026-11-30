<?php

namespace App\Http\Controllers;

use App\Http\Requests\ChatRecommendRequest;
use App\Support\ChatbotGuide;
use App\Support\ChatTranscript;
use Illuminate\Http\JsonResponse;

class ChatRecommendController extends Controller
{
    /**
     * Picks one listed service for the visitor's goal, billing, and budget.
     */
    public function __invoke(ChatRecommendRequest $request, ChatbotGuide $guide, ChatTranscript $transcript): JsonResponse
    {
        $result = $guide->recommend(
            $request->validated('category'),
            $request->string('billing')->toString(),
            $request->string('budget')->toString(),
        );

        $transcript->record(
            $request->user(),
            $request->validated('conversation'),
            $result['question'],
            $result['reply'],
        );

        unset($result['question']);

        return response()->json($result);
    }
}
