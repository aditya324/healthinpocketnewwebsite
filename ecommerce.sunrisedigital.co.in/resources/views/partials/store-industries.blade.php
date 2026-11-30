@php
    $industries = [
        [
            'name' => 'Healthcare & Wellness',
            'sectors' => ['Hospitals', 'Diagnostic Centres', 'Healthcare Providers', 'Wellness Centres'],
        ],
        [
            'name' => 'Education & Training',
            'sectors' => ['Schools', 'Colleges', 'Universities', 'Educational Institutions', 'Training Academies'],
        ],
        [
            'name' => 'Beauty & Aesthetics',
            'sectors' => ['Beauty Clinics', 'Aesthetic Clinics', 'Cosmetic & Skincare Centres'],
        ],
        [
            'name' => 'Retail, FMCG & Quick Commerce',
            'sectors' => ['FMCG Brands', 'Quick Commerce Platforms', 'Retail Businesses', 'Cake Centres'],
        ],
        [
            'name' => 'Real Estate & Infrastructure',
            'sectors' => ['Real Estate Developers', 'Property Businesses', 'Construction & Infrastructure Companies'],
        ],
        [
            'name' => 'Hospitality, Tourism & Events',
            'sectors' => ['Resorts', 'Convention Halls', 'Event Management Companies', 'Hospitality Businesses'],
        ],
        [
            'name' => 'Industrial & Corporate',
            'sectors' => ['Cement', 'Manufacturing', 'Industrial Brands', 'Corporate Enterprises'],
        ],
        [
            'name' => 'Government & Public Sector',
            'sectors' => ['Government Departments', 'Public Sector Organisations', 'Government Campaigns & Public Awareness Initiatives'],
        ],
    ];
@endphp

<section class="bg-[#f7f4ef]" aria-labelledby="industries-heading">
    <div class="mx-auto w-full max-w-[95.5vw] px-6 py-20 sm:px-8 lg:py-24">
        <p class="text-[11px] font-semibold tracking-[0.28em] text-[#c4a035] uppercase">Industries We Serve</p>
        <div class="mt-3 grid gap-5 lg:grid-cols-[minmax(0,1.1fr)_minmax(0,0.9fr)] lg:items-end lg:gap-16">
            <h2 id="industries-heading" class="max-w-xl text-3xl leading-tight font-medium text-[#1a1a1a] sm:text-4xl">Different Industries. One Digital Growth Partner.</h2>
            <p class="max-w-md text-sm leading-relaxed text-[#5c574f] sm:text-base lg:pb-1">Every business is different. We bring industry understanding and integrated digital solutions to help brands connect with their audiences and strengthen their market presence.</p>
        </div>

        <ol class="mt-14 border-t border-[#c6a15b]/50">
            @foreach ($industries as $index => $industry)
                <li class="grid items-baseline gap-x-8 gap-y-2 border-b border-[#e6dfd2] py-7 sm:grid-cols-[4.5rem_minmax(0,1fr)] lg:grid-cols-[4.5rem_minmax(14rem,0.8fr)_minmax(0,1.2fr)]">
                    <span aria-hidden="true" class="text-4xl leading-none font-semibold text-transparent [-webkit-text-stroke:1px_#c4a035]">{{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}</span>
                    <h3 class="text-xl font-medium text-[#1a1a1a] sm:text-2xl">{{ $industry['name'] }}</h3>
                    <p class="text-sm leading-relaxed text-[#6f6a64] sm:col-start-2 lg:col-start-auto">{{ implode('  ·  ', $industry['sectors']) }}</p>
                </li>
            @endforeach
        </ol>
    </div>
</section>
