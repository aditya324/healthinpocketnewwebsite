@php
    $capabilities = [
        'Social Media Creatives',
        'Brand Identity & Graphic Design',
        'Infographics & Carousels',
        'Reels & Short-Form Videos',
        'Product Photography & Videography',
        'Corporate Films',
        'Promotional Videos',
        'Advertising Creatives',
        'Marketing Campaign Designs',
    ];
@endphp

<section class="border-t border-[#e6dfd2] bg-[#f7f4ef]" aria-labelledby="creative-heading">
    <div class="mx-auto w-full max-w-[95.5vw] px-6 py-20 sm:px-8 lg:py-24">
        <p class="text-[11px] font-semibold tracking-[0.28em] text-[#c4a035] uppercase">Our Creative Capabilities</p>
        <div class="mt-3 grid gap-5 lg:grid-cols-[minmax(0,1.1fr)_minmax(0,0.9fr)] lg:items-end lg:gap-16">
            <h2 id="creative-heading" class="max-w-xl text-3xl leading-tight font-medium text-[#1a1a1a] sm:text-4xl">Creativity That Brings Brands to Life.</h2>
            <p class="max-w-md text-sm leading-relaxed text-[#5c574f] sm:text-base lg:pb-1">Every visual tells a story. Our creative team transforms ideas into engaging digital experiences that help brands communicate, connect and stand out.</p>
        </div>

        <p class="mt-14 flex items-end gap-5 border-b border-[#c6a15b]/50 pb-8">
            <span class="text-6xl leading-none font-medium tracking-tight text-[#c4a035] tabular-nums sm:text-7xl">
                <span class="sr-only">90,000+</span>
                <span aria-hidden="true"><span data-count="90000">0</span>+</span>
            </span>
            <span class="max-w-[10rem] pb-2 text-sm leading-snug text-[#5c574f]">Creatives Produced</span>
        </p>

        <p class="mt-10 text-[11px] font-semibold tracking-[0.28em] text-[#c4a035] uppercase">Our capabilities include</p>
        <ul class="mt-6 grid gap-x-10 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($capabilities as $index => $capability)
                <li class="border-t border-[#e6dfd2] py-5">
                    <span class="text-xs font-semibold tracking-[0.18em] text-[#c4a035] tabular-nums">{{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}</span>
                    <p class="mt-2 text-lg font-medium text-[#1a1a1a]">{{ $capability }}</p>
                </li>
            @endforeach
        </ul>
    </div>
</section>
