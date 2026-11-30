@extends('admin.layout')

@section('title', 'Saved chat')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.16em] text-[#b8860b]">Website</p>
            <h1 class="mt-1 text-3xl font-semibold tracking-tight text-[#1a1a1a]">{{ $conversation->user->name ?? 'Guest' }}</h1>
            <p class="mt-2 text-sm text-[#6f6a64]">Started {{ $conversation->created_at->format('d M Y, H:i') }}</p>
        </div>
        <a href="{{ route('admin.chatbot.conversations.index') }}" class="inline-flex h-11 items-center rounded-full border border-[#e4e0da] bg-white px-5 text-sm font-semibold text-[#1a1a1a] shadow-sm">All chats</a>
    </div>

    <div class="mt-6 max-w-3xl space-y-3">
        @foreach ($conversation->messages as $message)
            <div @class([
                'max-w-[85%] rounded-2xl px-4 py-3 text-sm leading-relaxed whitespace-pre-line',
                'ml-auto bg-[#f5b400] text-[#1a1a1a]' => $message->role === 'user',
                'bg-white text-[#1a1a1a] shadow-sm ring-1 ring-black/5' => $message->role !== 'user',
            ])>
                <p class="mb-1 text-[11px] font-semibold uppercase tracking-wide text-[#8a6914]">{{ $message->role === 'user' ? 'Visitor' : 'Assistant' }}</p>
                {{ $message->body }}
            </div>
        @endforeach
    </div>
@endsection
