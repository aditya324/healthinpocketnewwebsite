<?php

namespace App\Http\Controllers;

use App\Http\Requests\ChatLeadRequest;
use App\Mail\SupportReceivedMail;
use App\Models\ChatbotEvent;
use App\Models\SupportMessage;
use Illuminate\Http\JsonResponse;

class ChatLeadController extends Controller
{
    /**
     * Turns a visitor's details and chat summary into a support message, so the
     * team can reply by email. Only sent after the visitor ticks the consent box.
     */
    public function __invoke(ChatLeadRequest $request): JsonResponse
    {
        $message = SupportMessage::query()->create([
            'name' => $request->string('name')->toString(),
            'email' => $request->string('email')->toString(),
            'body' => "Sent from the website assistant.\n\n".$request->string('summary')->toString(),
            'status' => 'new',
        ]);

        SupportReceivedMail::deliver($message);

        ChatbotEvent::query()->create(['type' => 'lead']);

        return response()->json(['saved' => true]);
    }
}
