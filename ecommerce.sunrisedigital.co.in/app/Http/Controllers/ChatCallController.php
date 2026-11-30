<?php

namespace App\Http\Controllers;

use App\Http\Requests\ChatCallRequest;
use App\Mail\SupportReceivedMail;
use App\Models\ChatbotEvent;
use App\Models\SupportMessage;
use Illuminate\Http\JsonResponse;

class ChatCallController extends Controller
{
    /**
     * Books a call from the chat, using the same inbox as a support message
     * so the team can reply by email and call the number the visitor gave.
     */
    public function __invoke(ChatCallRequest $request): JsonResponse
    {
        $message = SupportMessage::query()->create([
            'name' => $request->string('name')->toString(),
            'email' => $request->string('email')->toString(),
            'body' => implode("\n\n", array_filter([
                'Call request from the website assistant.',
                'Phone: '.$request->string('phone')->toString(),
                'Preferred time: '.$request->string('preferred_time')->toString(),
                $request->string('summary')->toString(),
            ])),
            'status' => 'new',
        ]);

        SupportReceivedMail::deliver($message);

        ChatbotEvent::query()->create(['type' => 'call']);

        return response()->json(['saved' => true]);
    }
}
