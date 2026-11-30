@extends('admin.layout')

@section('title', 'Website assistant')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.16em] text-[#b8860b]">Website</p>
            <h1 class="mt-1 text-3xl font-semibold tracking-tight text-[#1a1a1a]">Website assistant</h1>
            <p class="mt-2 text-sm text-[#6f6a64]">The last 30 days. Questions the assistant could not answer, or that visitors marked unhelpful, are listed below so you can teach it the right answer.</p>
            <p class="mt-2 text-sm text-[#6f6a64]">Today the assistant has used {{ $geminiUsed }} of {{ $geminiLimit }} Gemini replies. You are emailed when it passes 80%.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.chatbot.conversations.index') }}" class="inline-flex h-11 items-center rounded-full border border-[#e4e0da] bg-white px-5 text-sm font-semibold text-[#1a1a1a] shadow-sm">Saved chats</a>
            <a href="{{ route('admin.chatbot.answers.index') }}" class="inline-flex h-11 items-center rounded-full border border-[#e4e0da] bg-white px-5 text-sm font-semibold text-[#1a1a1a] shadow-sm">Taught answers</a>
        </div>
    </div>

    <div class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            ['label' => 'Answer rate', 'value' => $answerRate === null ? '—' : $answerRate.'%'],
            ['label' => 'Answered', 'value' => $answered],
            ['label' => 'Could not answer', 'value' => $unanswered],
            ['label' => 'Marked unhelpful', 'value' => $unhelpful],
            ['label' => 'Marked helpful', 'value' => $helpful],
            ['label' => 'Team handoffs', 'value' => $handoffs],
            ['label' => 'Leads sent', 'value' => $leads],
            ['label' => 'Call requests', 'value' => $calls],
        ] as $stat)
            <div class="rounded-2xl border border-[#ebe6df] bg-white p-5 shadow-sm">
                <p class="text-sm text-[#6f6a64]">{{ $stat['label'] }}</p>
                <p class="mt-2 text-2xl font-semibold text-[#1a1a1a]">{{ $stat['value'] }}</p>
            </div>
        @endforeach
    </div>

    <div class="mt-6 overflow-hidden rounded-2xl border border-[#ebe6df] bg-white shadow-sm">
        <div class="border-b border-[#f3efe9] px-5 py-4">
            <h2 class="font-semibold text-[#1a1a1a]">Questions the assistant could not answer</h2>
            <p class="mt-1 text-xs text-[#8a8680]">Same questions are grouped together. Visitors are not identified.</p>
        </div>
        <table class="w-full min-w-[640px] text-left text-sm">
            <thead class="bg-[#fbfaf8] text-[#8a8680]">
                <tr>
                    <th class="px-5 py-3 font-medium">Question</th>
                    <th class="px-5 py-3 font-medium">Asked</th>
                    <th class="px-5 py-3 font-medium">Last asked</th>
                    <th class="px-5 py-3 font-medium"><span class="sr-only">Actions</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($unansweredQuestions as $item)
                    <tr class="border-t border-[#f3efe9]">
                        <td class="px-5 py-4 text-[#1a1a1a]">{{ $item->question }}</td>
                        <td class="px-5 py-4">{{ $item->asked }}</td>
                        <td class="px-5 py-4 text-[#6f6a64]">{{ \Illuminate\Support\Carbon::parse($item->last_asked_at)->format('d M Y, H:i') }}</td>
                        <td class="px-5 py-4 text-right">
                            <a href="{{ route('admin.chatbot.answers.create', ['question' => $item->question]) }}" class="inline-flex h-9 items-center rounded-full border border-[#e4e0da] px-3 text-sm font-medium text-[#1a1a1a] hover:bg-[#fbfaf8]">Teach an answer</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-5 py-8 text-[#6f6a64]">Nothing missed in the last 30 days.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-6 overflow-hidden rounded-2xl border border-[#ebe6df] bg-white shadow-sm">
        <div class="border-b border-[#f3efe9] px-5 py-4">
            <h2 class="font-semibold text-[#1a1a1a]">Replies visitors marked unhelpful</h2>
            <p class="mt-1 text-xs text-[#8a8680]">The question they asked is kept so you can teach a better answer. Visitors are not identified.</p>
        </div>
        <table class="w-full min-w-[640px] text-left text-sm">
            <thead class="bg-[#fbfaf8] text-[#8a8680]">
                <tr>
                    <th class="px-5 py-3 font-medium">Question</th>
                    <th class="px-5 py-3 font-medium">Marked</th>
                    <th class="px-5 py-3 font-medium">Last marked</th>
                    <th class="px-5 py-3 font-medium"><span class="sr-only">Actions</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($unhelpfulQuestions as $item)
                    <tr class="border-t border-[#f3efe9]">
                        <td class="px-5 py-4 text-[#1a1a1a]">{{ $item->question }}</td>
                        <td class="px-5 py-4">{{ $item->asked }}</td>
                        <td class="px-5 py-4 text-[#6f6a64]">{{ \Illuminate\Support\Carbon::parse($item->last_asked_at)->format('d M Y, H:i') }}</td>
                        <td class="px-5 py-4 text-right">
                            <a href="{{ route('admin.chatbot.answers.create', ['question' => $item->question]) }}" class="inline-flex h-9 items-center rounded-full border border-[#e4e0da] px-3 text-sm font-medium text-[#1a1a1a] hover:bg-[#fbfaf8]">Teach an answer</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-5 py-8 text-[#6f6a64]">No unhelpful replies in the last 30 days.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
