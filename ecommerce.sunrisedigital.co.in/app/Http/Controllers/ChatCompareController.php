<?php

namespace App\Http\Controllers;

use App\Http\Requests\ChatCompareRequest;
use App\Support\ChatbotGuide;
use App\Support\ChatTranscript;
use Illuminate\Http\JsonResponse;

class ChatCompareController extends Controller
{
    /**
     * Puts two catalog packages side by side. The prices come from the store, not the model.
     */
    public function __invoke(ChatCompareRequest $request, ChatbotGuide $guide, ChatTranscript $transcript): JsonResponse
    {
        $result = $guide->compare(
            $request->string('left')->toString(),
            $request->string('right')->toString(),
        );

        if ($result === null) {
            return response()->json([
                'message' => 'Choose two packages from the list.',
            ], 422);
        }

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
