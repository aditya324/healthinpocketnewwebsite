@php
    $figures = [
        ['value' => '500', 'label' => 'Clients Served'],
        ['value' => '60', 'label' => 'Active Clients'],
        ['value' => '450', 'label' => 'Projects Completed'],
        ['value' => '350', 'label' => 'Campaigns Executed'],
        ['value' => '10', 'label' => 'Years of Experience'],
        ['value' => '40', 'label' => 'Team Members'],
        ['value' => '90,000', 'label' => 'Creatives Produced'],
        ['value' => '15,000', 'label' => 'Leads Generated'],
    ];

    $places = ['India', 'UAE'];
@endphp

<section class="bg-[#111111] text-white" aria-labelledby="journey-heading">
    <div class="mx-auto w-full max-w-[95.5vw] px-6 py-20 sm:px-8 lg:py-24">
        <div class="flex flex-col gap-8 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <p class="text-[11px] font-semibold tracking-[0.28em] text-[#f5b400] uppercase">Our Journey</p>
                <h2 id="journey-heading" class="mt-3 max-w-xl text-3xl leading-tight font-medium sm:text-4xl">A decade of building digital possibilities.</h2>
            </div>
            <div class="flex flex-col gap-4 lg:items-end">
                <p class="max-w-sm text-sm leading-relaxed text-white/65 lg:text-right">Shaped by the businesses we've served, the projects we've delivered and the campaigns we've brought to life.</p>
                <ul class="flex gap-5">
                    @foreach ($places as $place)
                        <li class="inline-flex items-center gap-2 text-sm text-white/85">
                            <span class="h-1.5 w-1.5 rounded-full bg-[#f5b400]" aria-hidden="true"></span>
                            {{ $place }}
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>

        <dl data-counters class="mt-16 grid grid-cols-2 gap-x-8 gap-y-14 lg:grid-cols-4">
            @foreach ($figures as $figure)
                <div class="border-t border-white/15 pt-6">
                    <dt @class([
                        'font-medium tracking-tight text-white tabular-nums',
                        'text-4xl sm:text-5xl lg:text-6xl' => strlen($figure['value']) <= 4,
                        'text-3xl sm:text-4xl lg:text-5xl' => strlen($figure['value']) > 4,
                    ])>
                        <span class="sr-only">{{ $figure['value'] }}+</span>
                        <span aria-hidden="true"><span data-count="{{ (int) str_replace(',', '', $figure['value']) }}">0</span><span class="text-[#f5b400]">+</span></span>
                    </dt>
                    <dd class="mt-3 text-xs font-semibold tracking-[0.14em] text-white/55 uppercase">{{ $figure['label'] }}</dd>
                </div>
            @endforeach
        </dl>
    </div>
</section>
