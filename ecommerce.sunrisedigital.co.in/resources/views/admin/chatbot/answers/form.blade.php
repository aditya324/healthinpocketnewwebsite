@extends('admin.layout')

@section('title', $answer->exists ? 'Edit answer' : 'New answer')

@section('content')
    <p class="text-xs font-semibold uppercase tracking-[0.16em] text-[#b8860b]">Website</p>
    <h1 class="mt-1 text-3xl font-semibold tracking-tight text-[#1a1a1a]">{{ $answer->exists ? 'Edit answer' : 'New answer' }}</h1>

    @if ($errors->any())
        <div class="mt-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            <p class="font-semibold">This answer was not saved.</p>
            <ul class="mt-2 list-disc pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ $answer->exists ? route('admin.chatbot.answers.update', $answer) : route('admin.chatbot.answers.store') }}" class="mt-6 max-w-2xl rounded-2xl border border-[#ebe6df] bg-white p-6 shadow-sm">
        @csrf
        @if ($answer->exists)
            @method('PUT')
        @endif

        <div class="grid gap-4">
            <div>
                <label for="question" class="text-sm font-medium text-[#1a1a1a]">Visitor's question</label>
                <input id="question" name="question" type="text" maxlength="300" value="{{ old('question', $answer->question) }}" required class="mt-1.5 w-full rounded-xl border border-[#e4e0da] bg-white px-4 py-3 text-sm outline-none focus:border-[#f5b400]">
                <p class="mt-1 text-xs text-[#8a8680]">Write it the way a visitor would ask it. The assistant matches the meaning, not the exact words.</p>
                @error('question')
                    <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="answer" class="text-sm font-medium text-[#1a1a1a]">Answer</label>
                <textarea id="answer" name="answer" rows="6" maxlength="2000" required class="mt-1.5 w-full rounded-xl border border-[#e4e0da] bg-white px-4 py-3 text-sm outline-none focus:border-[#f5b400]">{{ old('answer', $answer->answer) }}</textarea>
                <p class="mt-1 text-xs text-[#8a8680]">Plain sentences. Do not promise delivery times or refunds that are not in the policies.</p>
                @error('answer')
                    <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
                @enderror
            </div>

            <label class="flex items-center gap-3 text-sm text-[#1a1a1a]">
                <input type="checkbox" name="is_active" value="1" class="h-4 w-4 rounded border-[#e4e0da]" @checked(old('is_active', $answer->is_active))>
                Use this answer
            </label>
        </div>

        <div class="mt-6 flex items-center gap-3">
            <button type="submit" class="inline-flex h-11 items-center rounded-full bg-[#f5b400] px-6 text-sm font-semibold text-[#1a1a1a] shadow-sm">Save</button>
            <a href="{{ route('admin.chatbot.answers.index') }}" class="text-sm font-medium text-[#6f6a64] underline underline-offset-4">Cancel</a>
        </div>
    </form>
@endsection
