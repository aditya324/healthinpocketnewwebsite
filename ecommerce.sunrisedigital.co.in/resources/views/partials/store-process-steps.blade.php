@php
    $steps = [
        [
            'number' => '01',
            'title' => 'Discover',
            'body' => 'Tell us about your business, goals and requirements.',
        ],
        [
            'number' => '02',
            'title' => 'Choose',
            'body' => 'Explore our services or create a customized package.',
        ],
        [
            'number' => '03',
            'title' => 'Get Started',
            'body' => 'Complete your purchase and share your project details.',
        ],
        [
            'number' => '04',
            'title' => 'Collaborate',
            'body' => 'Our team connects with you to plan and execute your project.',
        ],
        [
            'number' => '05',
            'title' => 'Grow Together',
            'body' => 'Review deliverables, track progress and continue building your brand.',
        ],
    ];
@endphp

<section class="bg-[#f7f4ef]" aria-labelledby="process-steps-heading">
    <div class="mx-auto w-full max-w-6xl px-6 py-16 sm:px-8 sm:py-20">
        <p class="text-center text-[11px] font-semibold tracking-[0.28em] text-[#c4a035] uppercase">Our Process</p>
        <h2 id="process-steps-heading" class="mt-4 text-center text-3xl font-semibold tracking-tight text-[#1a1a1a] sm:text-5xl">Simple to Start. Professional to Execute.</h2>
        <p class="mx-auto mt-4 max-w-xl text-center text-sm leading-relaxed text-[#5c5c5c] sm:text-base">From idea to long-term growth, we make the process clear, collaborative and result-driven.</p>

        <ol class="mt-14 grid gap-10 lg:grid-cols-5 lg:gap-6">
            @foreach ($steps as $step)
                <li class="relative">
                    @unless ($loop->last)
                        <span class="absolute top-10 left-5 h-[calc(100%+2.5rem)] w-px bg-[#ead89a] lg:hidden" aria-hidden="true"></span>
                        <span class="absolute top-5 left-10 hidden h-px w-[calc(100%-1rem)] bg-[#ead89a] lg:block" aria-hidden="true"></span>
                    @endunless
                    <p class="relative z-10 grid h-10 w-10 place-items-center rounded-full bg-[#f5b400] text-xs font-bold text-[#1a1a1a]">{{ $step['number'] }}</p>
                    <h3 class="mt-4 text-base font-semibold text-[#1a1a1a]">{{ $step['title'] }}</h3>
                    <p class="mt-2 text-sm leading-relaxed text-[#5c5c5c]">{{ $step['body'] }}</p>
                </li>
            @endforeach
        </ol>
    </div>
</section>
