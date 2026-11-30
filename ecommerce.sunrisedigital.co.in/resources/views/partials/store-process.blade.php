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

<section data-process class="relative overflow-hidden bg-[#111111] text-white" aria-labelledby="process-heading">
    {{-- <a
        href="{{ route('support') }}"
        class="absolute top-10 bottom-10 left-4 hidden items-center text-[11px] font-semibold tracking-[0.28em] text-[#c4a035] uppercase [writing-mode:vertical-rl] rotate-180 xl:flex"
    >
        Schedule your vibe check
    </a> --}}

    <div class="mx-auto w-full max-w-[95.5vw] px-6 py-16 sm:px-8 xl:pl-16">
        <p class="text-[11px] font-semibold tracking-[0.28em] text-[#c4a035] uppercase">Our Process</p>
        <h2 id="process-heading" class="mt-3 max-w-2xl text-3xl font-medium leading-tight sm:text-4xl">Simple to Start. Professional to Execute.</h2>

        <div data-rail class="relative mt-6 hidden h-52 md:block">
            <div data-bird class="process-bird pointer-events-none absolute bottom-1 z-10 -translate-x-1/2">
                <div data-bird-figure class="process-bird-figure">
                    <svg viewBox="84 70 260 266" class="w-32 overflow-visible" aria-hidden="true">
                        <g class="process-bird-lift">
                            <g class="process-bird-legs" fill="none" stroke="#febd00" stroke-width="4" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M188 270 L182 338"/>
                                <path d="M182 338 L170 348 M182 338 L182 350 M182 338 L196 348"/>
                                <path d="M230 272 L238 338"/>
                                <path d="M238 338 L226 348 M238 338 L240 350 M238 338 L252 348"/>
                            </g>
                            <path fill="#febd00" d="M 276 107 L 288 107 L 301 111 L 312 120 L 318 130 L 327 132 L 335 138 L 334 144 L 320 154 L 315 167 L 301 182 L 296 232 L 289 249 L 280 263 L 259 281 L 237 292 L 205 298 L 164 296 L 167 301 L 175 306 L 160 319 L 144 325 L 111 326 L 91 319 L 157 255 L 184 261 L 205 260 L 178 251 L 162 241 L 153 232 L 155 189 L 169 190 L 154 180 L 136 163 L 135 147 L 213 135 L 242 153 L 255 166 L 261 178 L 262 172 L 259 162 L 242 137 L 257 117 L 275 108 Z"/>
                            <g class="process-bird-wing process-bird-wing-upper">
                                <path fill="#febd00" stroke="#febd00" stroke-width="5" stroke-linejoin="round" d="M 134 161 L 119 139 L 109 113 L 106 99 L 106 79 L 106 78 L 176 114 L 232 146 Z"/>
                            </g>
                            <g class="process-bird-wing process-bird-wing-lower">
                                <path fill="#febd00" stroke="#febd00" stroke-width="5" stroke-linejoin="round" d="M 166 244 L 147 227 L 134 207 L 126 178 L 149 188 L 163 191 L 169 190 Z"/>
                            </g>
                            <circle cx="293.5" cy="134.4" r="6.8" fill="#111111"/>
                        </g>
                    </svg>
                </div>
                <span class="absolute bottom-0.5 left-1/2 w-8 -translate-x-1/2">
                    <span class="process-bird-shadow block h-1 w-full rounded-full bg-white/25"></span>
                </span>
            </div>
            <div class="absolute inset-x-0 bottom-0 h-px bg-[#c6a15b]"></div>
        </div>

        <div class="grid gap-8 md:grid-cols-5 md:gap-6">
            @foreach ($steps as $index => $step)
                <article
                    data-step
                    data-index="{{ $index }}"
                    tabindex="0"
                    @class([
                        'cursor-pointer pt-6 outline-none focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[#c6a15b] md:pt-8',
                        'border-t border-white/10 md:border-0' => $index > 0,
                    ])
                >
                    <h3 class="text-sm font-semibold tracking-[0.06em] text-white uppercase">
                        <span class="text-[#c6a15b]">{{ $step['number'] }}</span>
                        <span class="mx-1 text-white/35" aria-hidden="true">–</span>
                        {{ $step['title'] }}
                    </h3>
                    <p class="mt-3 text-[13px] leading-relaxed text-white/65">{{ $step['body'] }}</p>
                </article>
            @endforeach
        </div>
    </div>
</section>
