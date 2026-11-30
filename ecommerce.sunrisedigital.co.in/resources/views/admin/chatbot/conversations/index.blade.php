@extends('admin.layout')

@section('title', 'Saved chats')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.16em] text-[#b8860b]">Website</p>
            <h1 class="mt-1 text-3xl font-semibold tracking-tight text-[#1a1a1a]">Saved chats</h1>
            <p class="mt-2 max-w-2xl text-sm text-[#6f6a64]">The latest conversations with the website assistant. A name is shown only when the visitor was signed in.</p>
        </div>
        <a href="{{ route('admin.chatbot.index') }}" class="inline-flex h-11 items-center rounded-full border border-[#e4e0da] bg-white px-5 text-sm font-semibold text-[#1a1a1a] shadow-sm">Assistant dashboard</a>
    </div>

    <div class="mt-6 overflow-hidden rounded-2xl border border-[#ebe6df] bg-white shadow-sm">
        <table class="w-full min-w-[720px] text-left text-sm">
            <thead class="bg-[#fbfaf8] text-[#8a8680]">
                <tr>
                    <th class="px-5 py-3 font-medium">Visitor</th>
                    <th class="px-5 py-3 font-medium">Started with</th>
                    <th class="px-5 py-3 font-medium">Messages</th>
                    <th class="px-5 py-3 font-medium">Updated</th>
                    <th class="px-5 py-3 font-medium"><span class="sr-only">Actions</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($conversations as $conversation)
                    <tr class="border-t border-[#f3efe9]">
                        <td class="px-5 py-4 font-medium text-[#1a1a1a]">{{ $conversation->user->name ?? 'Guest' }}</td>
                        <td class="max-w-md px-5 py-4 text-[#6f6a64]">{{ \Illuminate\Support\Str::limit($conversation->preview ?? '', 120) }}</td>
                        <td class="px-5 py-4">{{ $conversation->messages_count }}</td>
                        <td class="px-5 py-4 text-[#6f6a64]">{{ $conversation->updated_at->format('d M Y, H:i') }}</td>
                        <td class="px-5 py-4 text-right">
                            <a href="{{ route('admin.chatbot.conversations.show', $conversation) }}" class="inline-flex h-9 items-center rounded-full border border-[#e4e0da] px-3 text-sm font-medium text-[#1a1a1a] hover:bg-[#fbfaf8]">Read</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-5 py-8 text-[#6f6a64]">No chats have been saved yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
