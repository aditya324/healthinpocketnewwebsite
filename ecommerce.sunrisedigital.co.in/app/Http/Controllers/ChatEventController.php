<?php

namespace App\Http\Controllers;

use App\Http\Requests\ChatEventRequest;
use App\Models\ChatbotEvent;
use Illuminate\Http\Response;

class ChatEventController extends Controller
{
    /**
     * Counts a visitor choosing one of the team handoff options.
     */
    public function __invoke(ChatEventRequest $request): Response
    {
        ChatbotEvent::query()->create([
            'type' => $request->string('type')->toString(),
        ]);

        return response()->noContent();
    }
}
