@php
    $reasons = [
        [
            'number' => '01',
            'title' => 'Everything Under One Roof',
            'body' => 'From branding and marketing to technology and advertising, access multiple solutions through one partner.',
        ],
        [
            'number' => '02',
            'title' => 'Experienced Professionals',
            'body' => 'A dedicated team of 40+ professionals bringing ideas, expertise and execution together.',
        ],
        [
            'number' => '03',
            'title' => 'Industry-Focused Solutions',
            'body' => 'We understand different industries and create solutions aligned with their unique business needs.',
        ],
        [
            'number' => '04',
            'title' => 'End-to-End Execution',
            'body' => 'From initial consultation and planning to implementation and ongoing support, we work alongside your business.',
        ],
    ];
@endphp

<section class="bg-[#f7f4ef]" aria-labelledby="why-choose-heading">
    <div class="mx-auto grid w-full max-w-[95.5vw] gap-14 px-6 py-20 sm:px-8 lg:grid-cols-[minmax(0,0.9fr)_minmax(0,1.1fr)] lg:gap-20 lg:py-24">
        <div class="lg:sticky lg:top-28 lg:self-start">
            <p class="text-[11px] font-semibold tracking-[0.28em] text-[#c4a035] uppercase">Why Sunrise</p>
            <h2 id="why-choose-heading" class="mt-3 max-w-lg text-3xl leading-tight font-medium text-[#1a1a1a] sm:text-4xl">More than an agency. Your partner in digital growth.</h2>
            <p class="mt-5 max-w-md text-sm leading-relaxed text-[#5c574f] sm:text-base">At Sunrise Digital, we combine creativity, technology and strategic thinking to help businesses move forward.</p>

            <p class="mt-10 flex items-baseline gap-4">
                <span class="text-5xl leading-none font-medium tracking-tight text-[#c4a035] tabular-nums">
                    <span class="sr-only">40+</span>
                    <span aria-hidden="true"><span data-count="40">0</span>+</span>
                </span>
                <span class="max-w-[14rem] text-sm leading-snug text-[#5c574f]">dedicated professionals bringing ideas, expertise and execution together.</span>
            </p>

            <a href="{{ route('categories.index') }}" class="mt-10 inline-flex items-center gap-2 border-b border-[#1a1a1a] pb-1 text-sm font-semibold text-[#1a1a1a] transition hover:border-[#c4a035] hover:text-[#a68420]">
                Explore All Services
                <span aria-hidden="true">→</span>
            </a>
        </div>

        <ol class="grid gap-x-10 gap-y-14 sm:grid-cols-2">
            @foreach ($reasons as $reason)
                <li class="border-t border-[#c6a15b]/50 pt-6">
                    <span aria-hidden="true" class="block text-6xl leading-none font-semibold text-transparent [-webkit-text-stroke:1px_#c4a035]">{{ $reason['number'] }}</span>
                    <h3 class="mt-6 text-base font-semibold text-[#1a1a1a]">{{ $reason['title'] }}</h3>
                    <p class="mt-2 text-sm leading-relaxed text-[#5c574f]">{{ $reason['body'] }}</p>
                </li>
            @endforeach
        </ol>
    </div>
</section>
