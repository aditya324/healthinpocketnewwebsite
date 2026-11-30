<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ChatbotAnswerRequest;
use App\Models\ChatbotAnswer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ChatbotAnswerController extends Controller
{
    public function index(): View
    {
        return view('admin.chatbot.answers.index', [
            'answers' => ChatbotAnswer::query()->orderByDesc('is_active')->orderBy('id')->get(),
        ]);
    }

    public function create(Request $request): View
    {
        return view('admin.chatbot.answers.form', [
            'answer' => new ChatbotAnswer([
                'question' => Str::limit((string) $request->string('question')->trim(), 300, ''),
                'is_active' => true,
            ]),
        ]);
    }

    public function store(ChatbotAnswerRequest $request): RedirectResponse
    {
        ChatbotAnswer::query()->create($request->validated());

        return redirect()
            ->route('admin.chatbot.answers.index')
            ->with('status', 'Answer saved. The assistant will use it from now on.');
    }

    public function edit(ChatbotAnswer $answer): View
    {
        return view('admin.chatbot.answers.form', [
            'answer' => $answer,
        ]);
    }

    public function update(ChatbotAnswerRequest $request, ChatbotAnswer $answer): RedirectResponse
    {
        $answer->update($request->validated());

        return redirect()
            ->route('admin.chatbot.answers.index')
            ->with('status', 'Answer saved. The assistant will use it from now on.');
    }

    public function destroy(ChatbotAnswer $answer): RedirectResponse
    {
        $answer->delete();

        return redirect()
            ->route('admin.chatbot.answers.index')
            ->with('status', 'Answer deleted.');
    }
}
