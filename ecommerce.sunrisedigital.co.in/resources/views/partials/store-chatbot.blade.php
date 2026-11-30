@php
    $viewedService = request()->route('service');
    $viewedPlan = request()->route('plan');
    $viewedCategory = request()->route('category');

    $chatbotPage = match (true) {
        $viewedService instanceof \App\Models\Service => ['type' => 'service', 'slug' => $viewedService->slug, 'name' => $viewedService->name],
        $viewedPlan instanceof \App\Models\Plan => ['type' => 'package', 'slug' => $viewedPlan->slug, 'name' => $viewedPlan->name],
        $viewedCategory instanceof \App\Models\Category => ['type' => 'category', 'slug' => $viewedCategory->slug, 'name' => $viewedCategory->name],
        default => null,
    };

    $chatbotStarters = match ($chatbotPage['type'] ?? null) {
        'service', 'package' => ['What is included in this '.$chatbotPage['type'].'?', 'How does buying work?', 'Show me pricing'],
        'category' => ['Which service here suits me?', 'How does buying work?', 'Show me pricing'],
        default => ['Which package suits a startup?', 'Show me pricing', 'How does buying work?'],
    };

    $chatbotGreeting = $chatbotPage === null
        ? null
        : 'Hi there! I see you are looking at '.$chatbotPage['name'].'. Ask me what is included, how buying works, or anything else about it.';

    $chatbotNudge = ($chatbotPage['type'] ?? null) === 'service'
        ? 'Want me to explain what is included in '.$chatbotPage['name'].'?'
        : '';
@endphp
<div
    data-chatbot
    data-chatbot-endpoint="{{ route('chatbot.message') }}"
    data-chatbot-context="{{ json_encode($chatbotPage === null ? null : ['type' => $chatbotPage['type'], 'slug' => $chatbotPage['slug']]) }}"
    data-chatbot-greeting="{{ $chatbotGreeting }}"
    data-chatbot-starters="{{ json_encode($chatbotStarters) }}"
    data-chatbot-followups="{{ json_encode(['How do I get a custom quote?']) }}"
    data-chatbot-whatsapp="{{ \App\Support\WhatsApp::url() }}"
    data-chatbot-support="{{ route('support') }}"
    data-chatbot-event="{{ route('chatbot.event') }}"
    data-chatbot-lead="{{ route('chatbot.lead') }}"
    data-chatbot-guide="{{ route('chatbot.guide') }}"
    data-chatbot-recommend="{{ route('chatbot.recommend') }}"
    data-chatbot-compare="{{ route('chatbot.compare') }}"
    data-chatbot-feedback="{{ route('chatbot.feedback') }}"
    data-chatbot-call="{{ route('chatbot.call') }}"
    data-chatbot-cart="{{ route('cart.index') }}"
    data-chatbot-nudge="{{ $chatbotNudge }}"
    data-chatbot-customer="{{ auth('web')->id() }}"
    data-chatbot-quote="{{ $viewedService instanceof \App\Models\Service ? route('quotes.create', $viewedService) : '' }}"
>
    <template data-chatbot-avatar>
        <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-[#f5b400] text-[#1a1a1a]" aria-hidden="true">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor">
                <path d="M12 2.5l1.9 5.6 5.6 1.9-5.6 1.9L12 17.5l-1.9-5.6L4.5 10l5.6-1.9L12 2.5Z"/>
                <path d="M19 15.5l.8 2.2 2.2.8-2.2.8-.8 2.2-.8-2.2-2.2-.8 2.2-.8.8-2.2Z"/>
            </svg>
        </span>
    </template>

    <button
        type="button"
        data-chatbot-open
        aria-expanded="false"
        aria-controls="store-chatbot-panel"
        aria-label="Chat with the Sunrise assistant"
        class="fixed bottom-4 left-4 z-40 flex h-14 items-center gap-2.5 rounded-full bg-[#161616] py-0 pr-3 pl-2.5 text-sm font-semibold text-white shadow-[0_12px_32px_rgba(0,0,0,0.3)] ring-1 ring-white/10 transition hover:-translate-y-0.5 hover:bg-[#242424] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#f5b400] sm:bottom-6 sm:left-6 sm:pr-5"
    >
        <span class="relative grid h-9 w-9 place-items-center rounded-full bg-[#f5b400] text-[#1a1a1a]">
            <svg class="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1-4.6A8 8 0 1 1 21 12Z"/>
            </svg>
            <span class="absolute -top-0.5 -right-0.5 h-3 w-3 rounded-full border-2 border-[#161616] bg-[#4ade80]"></span>
        </span>
        <span class="hidden sm:inline">Ask Sunrise</span>
    </button>

    <div id="store-chatbot-panel" data-chatbot-panel class="fixed inset-x-3 bottom-[5.5rem] z-50 hidden sm:inset-x-auto sm:bottom-24 sm:left-6 sm:w-[26rem]">
        <div data-chatbot-dialog class="flex h-[min(36rem,calc(100dvh-8rem))] flex-col overflow-hidden rounded-3xl bg-white shadow-[0_24px_64px_rgba(0,0,0,0.28)] ring-1 ring-black/5" role="dialog" aria-label="Sunrise assistant">
            <div class="flex items-center gap-3 bg-[#161616] px-4 py-3.5 text-white">
                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-[#f5b400] text-[#1a1a1a]" aria-hidden="true">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor">
                        <path d="M12 2.5l1.9 5.6 5.6 1.9-5.6 1.9L12 17.5l-1.9-5.6L4.5 10l5.6-1.9L12 2.5Z"/>
                        <path d="M19 15.5l.8 2.2 2.2.8-2.2.8-.8 2.2-.8-2.2-2.2-.8 2.2-.8.8-2.2Z"/>
                    </svg>
                </span>
                <div class="min-w-0 flex-1">
                    <p class="text-sm leading-tight font-semibold">Sunrise Assistant</p>
                    <p class="mt-0.5 flex items-center gap-1.5 text-xs text-white/70">
                        <span class="h-1.5 w-1.5 rounded-full bg-[#4ade80]" aria-hidden="true"></span>
                        Online, ask about services and pricing
                    </p>
                </div>
                <button type="button" data-chatbot-reset class="grid h-9 w-9 place-items-center rounded-full text-white/75 transition hover:bg-white/10 hover:text-white" aria-label="Start a new chat" title="Start a new chat">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M3 12a9 9 0 1 0 3-6.7L3 8"/>
                        <path d="M3 3v5h5"/>
                    </svg>
                </button>
                <button type="button" data-chatbot-close class="grid h-9 w-9 place-items-center rounded-full text-white/75 transition hover:bg-white/10 hover:text-white" aria-label="Close assistant">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                        <path d="M18 6 6 18M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <div data-chatbot-log class="relative flex-1 space-y-4 overflow-y-auto bg-[#f7f4ef] px-4 py-5 text-sm [scrollbar-width:thin]" aria-live="polite"></div>

            <div data-chatbot-starters class="flex flex-wrap gap-2 bg-[#f7f4ef] px-4 pb-4"></div>

            <form data-chatbot-form class="border-t border-[#ece7e0] bg-white px-3 pt-3 pb-2.5">
                @csrf
                <div class="flex items-center gap-2 rounded-full border border-[#e4ddd0] bg-[#faf8f4] py-1.5 pr-1.5 pl-4 transition focus-within:border-[#f5b400] focus-within:bg-white">
                    <label for="store-chatbot-input" class="sr-only">Your question</label>
                    <input
                        id="store-chatbot-input"
                        data-chatbot-input
                        type="text"
                        maxlength="300"
                        autocomplete="off"
                        placeholder="Type your question…"
                        class="min-w-0 flex-1 bg-transparent text-sm text-[#1a1a1a] placeholder:text-[#8a8680] focus:outline-none"
                    >
                    <button type="submit" data-chatbot-send class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-[#f5b400] text-[#1a1a1a] transition hover:bg-[#e0a300] disabled:cursor-not-allowed disabled:opacity-50" aria-label="Send message">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 19V5M5 12l7-7 7 7"/>
                        </svg>
                    </button>
                </div>
                <p class="mt-2 text-center text-[11px] leading-snug text-[#8a8680]">
                    AI replies can be wrong. For orders and quotes, use the
                    <a href="{{ route('support') }}" class="font-medium text-[#8a6914] underline">support form</a>.
                </p>
            </form>
        </div>
    </div>
</div>
