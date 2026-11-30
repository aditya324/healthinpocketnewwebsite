@php
    $filters = ['All', 'Healthcare', 'Education', 'Branding', 'Digital Marketing', 'Website Development', 'Advertising', 'Video Production'];

    $description = "A customized digital communication and marketing solution designed around the client's business objectives.";

    $projects = [
        [
            'name' => 'Healthcare Awareness Campaign',
            'industry' => 'Healthcare',
            'services' => ['Social Media', 'Creative Design', 'Digital Marketing'],
            'categories' => ['Healthcare', 'Digital Marketing'],
        ],
        [
            'name' => 'Admissions Website Experience',
            'industry' => 'Education',
            'services' => ['Website Development', 'Digital Marketing'],
            'categories' => ['Education', 'Website Development', 'Digital Marketing'],
        ],
        [
            'name' => 'Clinic Brand Identity',
            'industry' => 'Beauty & Aesthetics',
            'services' => ['Brand Identity', 'Graphic Design', 'Social Media'],
            'categories' => ['Branding'],
        ],
        [
            'name' => 'Property Launch Advertising',
            'industry' => 'Real Estate & Infrastructure',
            'services' => ['Advertising Creatives', 'Campaign Design'],
            'categories' => ['Advertising'],
        ],
        [
            'name' => 'Resort Promotional Film',
            'industry' => 'Hospitality, Tourism & Events',
            'services' => ['Promotional Videos', 'Videography'],
            'categories' => ['Video Production'],
        ],
        [
            'name' => 'Hospital Digital Presence',
            'industry' => 'Healthcare',
            'services' => ['Website Development', 'Brand Identity', 'Social Media'],
            'categories' => ['Healthcare', 'Website Development', 'Branding'],
        ],
        [
            'name' => 'Institute Reels & Video Series',
            'industry' => 'Education',
            'services' => ['Reels & Short-Form Videos', 'Promotional Videos'],
            'categories' => ['Education', 'Video Production'],
        ],
        [
            'name' => 'FMCG Product Launch',
            'industry' => 'Retail, FMCG & Quick Commerce',
            'services' => ['Product Photography', 'Advertising Creatives', 'Digital Marketing'],
            'categories' => ['Advertising', 'Digital Marketing'],
        ],
        [
            'name' => 'Corporate Brand Film',
            'industry' => 'Industrial & Corporate',
            'services' => ['Corporate Films', 'Brand Identity'],
            'categories' => ['Branding', 'Video Production'],
        ],
    ];
@endphp

<section data-portfolio class="bg-[#111111] text-white" aria-labelledby="portfolio-heading">
    <div class="mx-auto w-full max-w-[95.5vw] px-6 py-20 sm:px-8 lg:py-24">
        <p class="text-[11px] font-semibold tracking-[0.28em] text-[#f5b400] uppercase">Our Portfolio</p>
        <div class="mt-3 grid gap-5 lg:grid-cols-[minmax(0,1.1fr)_minmax(0,0.9fr)] lg:items-end lg:gap-16">
            <h2 id="portfolio-heading" class="max-w-xl text-3xl leading-tight font-medium sm:text-4xl">Our Work. Our Expertise. Our Impact.</h2>
            <p class="max-w-md text-sm leading-relaxed text-white/65 sm:text-base lg:pb-1">Take a look at the creative, technology and marketing solutions we've developed for businesses across industries.</p>
        </div>

        <div class="mt-12 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex flex-wrap gap-2" role="group" aria-label="Filter projects">
                @foreach ($filters as $filter)
                    <button
                        type="button"
                        data-filter="{{ $filter }}"
                        aria-pressed="{{ $loop->first ? 'true' : 'false' }}"
                        @if ($loop->first) data-active @endif
                        class="rounded-full border border-white/15 px-4 py-2 text-sm font-medium text-white/70 transition-colors duration-300 hover:border-white/40 hover:text-white data-active:border-[#f5b400] data-active:bg-[#f5b400] data-active:text-[#111111]"
                    >{{ $filter }}</button>
                @endforeach
            </div>
            <p class="text-sm text-white/50" aria-live="polite" data-portfolio-count>{{ count($projects) }} projects</p>
        </div>

        <div class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($projects as $index => $project)
                <article
                    data-project
                    data-categories="{{ implode('|', $project['categories']) }}"
                    class="group flex flex-col rounded-2xl border border-white/10 bg-[#161616] p-7 transition duration-300 hover:-translate-y-1 hover:border-[#f5b400]/60"
                >
                    <span data-project-number aria-hidden="true" class="text-4xl leading-none font-semibold text-transparent [-webkit-text-stroke:1px_rgba(245,180,0,0.55)]">{{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}</span>
                    <h3 class="mt-6 text-xl font-medium">{{ $project['name'] }}</h3>

                    <dl class="mt-5 space-y-4 text-sm">
                        <div>
                            <dt class="text-[11px] font-semibold tracking-[0.14em] text-[#f5b400] uppercase">Industry</dt>
                            <dd class="mt-1 text-white/90">{{ $project['industry'] }}</dd>
                        </div>
                        <div>
                            <dt class="text-[11px] font-semibold tracking-[0.14em] text-[#f5b400] uppercase">Services</dt>
                            <dd class="mt-2 flex flex-wrap gap-2">
                                @foreach ($project['services'] as $service)
                                    <span class="rounded-full border border-white/15 bg-white/5 px-3 py-1 text-xs text-white/80">{{ $service }}</span>
                                @endforeach
                            </dd>
                        </div>
                    </dl>

                    <p class="mt-5 text-sm leading-relaxed text-white/60">{{ $description }}</p>
                </article>
            @endforeach
        </div>
    </div>
</section>
