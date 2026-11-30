<?php

namespace App\Http\Controllers;

use App\Support\ChatbotGuide;
use Illuminate\Http\JsonResponse;

class ChatGuideController extends Controller
{
    /**
     * The categories and packages the widget offers in the finder and comparison.
     */
    public function __invoke(ChatbotGuide $guide): JsonResponse
    {
        return response()->json($guide->options());
    }
}
