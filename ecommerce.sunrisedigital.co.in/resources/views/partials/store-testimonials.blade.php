@php
    $testimonials = [
        [
            'quote' => 'We used social media to reach youth and people of shivamogga dist. effectively with the help of SUNRISE DIGITAL MEDIA. They helped us to create history in Shivamogga MP General Election 2019, we secured 76.43 % of polling. Its an highest polling recorded ever at Shivamogga District MP General Election.',
            'initials' => 'KD',
            'name' => 'KA Dayananda',
            'designation' => 'District Commissioner',
            'company' => 'Bangalore Urban',
        ],
        [
            'quote' => 'Really impressed about sunrise digital media team with their quick understanding of our hospital services and ability to produce original, clever and meaningful posts every day. They are brilliant at transforming our ideas into great social media marketing. We are now reaching a bigger audience with a more positive way',
            'initials' => 'DS',
            'name' => 'Dr. Dhananjay Sarji',
            'designation' => 'Founder',
            'company' => 'Sarji Hospital',
        ],
        [
            'quote' => 'Brand positioning and social media presence is very important for growth stage start-ups. It is an iterative and indefinite process which requires expertise and skilled human resources. Sunrise digital media helped us build this. They took up the ownership and responsibility, delivered a lot of brand building campaigns. This helped us boost our social media presence.',
            'initials' => 'PV',
            'name' => 'Pavan',
            'designation' => 'CEO',
            'company' => 'CakeZone, Bangalore',
        ],
    ];
@endphp

<section class="border-t border-[#e6dfd2] bg-[#f7f4ef]" aria-labelledby="testimonials-heading">
    <div class="mx-auto w-full max-w-[95.5vw] px-6 py-20 sm:px-8 lg:py-24">
        <p class="text-[11px] font-semibold tracking-[0.28em] text-[#c4a035] uppercase">Client Testimonials</p>
        <div class="mt-3 grid gap-5 lg:grid-cols-[minmax(0,1.1fr)_minmax(0,0.9fr)] lg:items-end lg:gap-16">
            <h2 id="testimonials-heading" class="max-w-xl text-3xl leading-tight font-medium text-[#1a1a1a] sm:text-4xl">Trusted Partnerships. Meaningful Experiences.</h2>
            <p class="max-w-md text-sm leading-relaxed text-[#5c574f] sm:text-base lg:pb-1">We believe strong partnerships are built through understanding, collaboration and consistent execution.</p>
        </div>

        <ul class="mt-16 grid gap-x-12 gap-y-14 lg:grid-cols-3">
            @foreach ($testimonials as $testimonial)
                <li class="flex flex-col border-t border-[#c6a15b]/50 pt-8">
                    <span aria-hidden="true" class="block text-7xl leading-none font-semibold text-[#c4a035]">&ldquo;</span>
                    <blockquote class="mt-4 flex-1">
                        <p class="text-base leading-relaxed text-[#1a1a1a] sm:text-lg">{{ $testimonial['quote'] }}</p>
                    </blockquote>
                    <footer class="mt-10 flex items-center gap-4">
                        <span aria-hidden="true" class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-[#FFEADD] text-sm font-semibold tracking-wide text-[#1a1a1a]">{{ $testimonial['initials'] }}</span>
                        <div>
                            <p class="text-sm font-semibold text-[#1a1a1a]">{{ $testimonial['name'] }}</p>
                            <p class="mt-1 text-sm text-[#5c574f]">{{ $testimonial['designation'] }} | {{ $testimonial['company'] }}</p>
                        </div>
                    </footer>
                </li>
            @endforeach
        </ul>
    </div>
</section>
