<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ChatbotConversation;
use App\Models\ChatbotMessage;
use Illuminate\View\View;

class ChatbotConversationController extends Controller
{
    /**
     * Recent chats saved from the website assistant. Visitors are named only
     * when they were signed in.
     */
    public function index(): View
    {
        return view('admin.chatbot.conversations.index', [
            'conversations' => ChatbotConversation::query()
                ->with('user:id,name')
                ->withCount('messages')
                ->addSelect([
                    'preview' => ChatbotMessage::query()
                        ->select('body')
                        ->whereColumn('chatbot_conversation_id', 'chatbot_conversations.id')
                        ->orderBy('id')
                        ->limit(1),
                ])
                ->latest('updated_at')
                ->limit(40)
                ->get(),
        ]);
    }

    public function show(ChatbotConversation $conversation): View
    {
        $conversation->load(['user:id,name', 'messages']);

        return view('admin.chatbot.conversations.show', [
            'conversation' => $conversation,
        ]);
    }
}
