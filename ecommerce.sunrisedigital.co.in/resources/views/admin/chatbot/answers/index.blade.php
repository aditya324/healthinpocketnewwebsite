@extends('admin.layout')

@section('title', 'Taught answers')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.16em] text-[#b8860b]">Website</p>
            <h1 class="mt-1 text-3xl font-semibold tracking-tight text-[#1a1a1a]">Taught answers</h1>
            <p class="mt-2 text-sm text-[#6f6a64]">Answers you write here are given to the assistant as guidance. Turn one off to stop using it without deleting it.</p>
        </div>
        <a href="{{ route('admin.chatbot.answers.create') }}" class="inline-flex h-11 items-center rounded-full bg-[#f5b400] px-5 text-sm font-semibold text-[#1a1a1a] shadow-sm">New answer</a>
    </div>

    <div class="mt-6 overflow-hidden rounded-2xl border border-[#ebe6df] bg-white shadow-sm">
        <table class="w-full min-w-[640px] text-left text-sm">
            <thead class="bg-[#fbfaf8] text-[#8a8680]">
                <tr>
                    <th class="px-5 py-3 font-medium">Question</th>
                    <th class="px-5 py-3 font-medium">Answer</th>
                    <th class="px-5 py-3 font-medium">Status</th>
                    <th class="px-5 py-3 font-medium"><span class="sr-only">Actions</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($answers as $answer)
                    <tr class="border-t border-[#f3efe9] align-top">
                        <td class="px-5 py-4 font-medium text-[#1a1a1a]">{{ $answer->question }}</td>
                        <td class="px-5 py-4 text-[#6f6a64]">{{ \Illuminate\Support\Str::limit($answer->answer, 140) }}</td>
                        <td class="px-5 py-4">{{ $answer->is_active ? 'On' : 'Off' }}</td>
                        <td class="px-5 py-4">
                            <div class="flex items-center justify-end gap-2">
                                <a href="{{ route('admin.chatbot.answers.edit', $answer) }}" class="inline-flex h-9 items-center rounded-full border border-[#e4e0da] px-3 text-sm font-medium text-[#1a1a1a] hover:bg-[#fbfaf8]">Edit</a>
                                <form method="POST" action="{{ route('admin.chatbot.answers.destroy', $answer) }}" data-confirm-title="Delete this answer?" data-confirm-body="The assistant will stop using it." data-confirm-accept="Delete" data-confirm-tone="danger">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="inline-flex h-9 items-center rounded-full px-3 text-sm font-medium text-[#9b2c2c] hover:bg-[#fdecec]">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-5 py-8 text-[#6f6a64]">No taught answers yet. Add one from the questions the assistant could not answer.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
