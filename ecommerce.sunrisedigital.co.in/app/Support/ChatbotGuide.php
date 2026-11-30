<?php

namespace App\Support;

use App\Models\Category;
use App\Models\Plan;
use App\Models\Service;
use Illuminate\Support\Collection;

class ChatbotGuide
{
    /**
     * @var array<string, array{floor: ?int, ceiling: ?int, label: string}>
     */
    private const BUDGETS = [
        'under-10' => ['floor' => null, 'ceiling' => 10000, 'label' => 'under ₹10,000'],
        '10-25' => ['floor' => null, 'ceiling' => 25000, 'label' => 'up to ₹25,000'],
        '25-50' => ['floor' => null, 'ceiling' => 50000, 'label' => 'up to ₹50,000'],
        'over-50' => ['floor' => 50000, 'ceiling' => null, 'label' => 'above ₹50,000'],
    ];

    public function __construct(private ChatbotPresentation $presentation) {}

    /**
     * Categories and packages the visitor can pick from in the widget.
     *
     * @return array{goals: list<array{slug: string, name: string}>, options: list<array{kind: string, slug: string, name: string, price: string}>}
     */
    public function options(): array
    {
        $services = Service::query()
            ->where('is_active', true)
            ->where('is_listed', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->map(function (Service $service): array {
                $card = $this->presentation->serviceCard($service);

                return [
                    'kind' => 'service',
                    'slug' => $service->slug,
                    'name' => $card['name'],
                    'price' => $card['price'],
                ];
            });

        $plans = Plan::query()
            ->active()
            ->get()
            ->map(function (Plan $plan): array {
                $card = $this->presentation->planCard($plan);

                return [
                    'kind' => 'plan',
                    'slug' => $plan->slug,
                    'name' => $card['name'],
                    'price' => $card['price'],
                ];
            });

        return [
            'goals' => Category::query()
                ->active()
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get()
                ->map(fn (Category $category): array => [
                    'slug' => $category->slug,
                    'name' => $category->name,
                ])
                ->values()
                ->all(),
            'options' => $services->concat($plans)->values()->all(),
        ];
    }

    /**
     * The highest listed service that fits the budget, or the nearest one.
     *
     * @return array{reply: string, question: string, cards: list<array{kind: string, name: string, price: string, url: string, cart_url: ?string}>, followups: list<array{label: string, action: string}>}
     */
    public function recommend(?string $categorySlug, string $billing, string $budget): array
    {
        $band = self::BUDGETS[$budget];
        $category = $categorySlug === null || $categorySlug === ''
            ? null
            : Category::query()->active()->where('slug', $categorySlug)->first();

        $question = 'Help me choose a '.$billing.' package'
            .($category === null ? '' : ' in '.$category->name)
            .', budget '.$band['label'].'.';

        if ($categorySlug !== null && $categorySlug !== '' && $category === null) {
            return [
                'reply' => 'I could not find a package in that range. The [support form]('.route('support').') is the best next step, and the team will suggest one.',
                'question' => $question,
                'cards' => [],
                'followups' => $this->presentation->choiceFollowups(),
            ];
        }

        $services = Service::query()
            ->where('is_active', true)
            ->where('is_listed', true)
            ->when($category !== null, fn ($query) => $query->where('category_id', $category->id))
            ->when($billing === 'monthly', fn ($query) => $query->where('billing_type', 'monthly'))
            ->when($billing === 'one-time', fn ($query) => $query->where('billing_type', '!=', 'monthly'))
            ->orderBy('price')
            ->get();

        $service = $this->pick($services, $band['floor'], $band['ceiling']);

        if ($service === null) {
            return [
                'reply' => 'I could not find a package in that range. The [support form]('.route('support').') is the best next step, and the team will suggest one.',
                'question' => $question,
                'cards' => [],
                'followups' => $this->presentation->choiceFollowups(),
            ];
        }

        $card = $this->presentation->serviceCard($service);
        $about = is_string($service->short_description) && $service->short_description !== ''
            ? ' '.$service->short_description
            : '';
        $fit = $this->within($service, $band['floor'], $band['ceiling'])
            ? 'is the closest fit'
            : 'is the nearest we have, though it sits outside that budget';

        return [
            'reply' => 'For a '.$billing.' budget '.$band['label'].', **['.$service->name.']('.$card['url'].')** at **'.$card['price'].'** '.$fit.'.'.$about,
            'question' => $question,
            'cards' => [$card],
            'followups' => $this->presentation->choiceFollowups(),
        ];
    }

    /**
     * A side-by-side of two catalog items, or null when either one is missing.
     *
     * @return array{reply: string, question: string, cards: list<array{kind: string, name: string, price: string, url: string, cart_url: ?string}>, followups: list<array{label: string, action: string}>}|null
     */
    public function compare(string $left, string $right): ?array
    {
        $first = $this->describe($left);
        $second = $this->describe($right);

        if ($first === null || $second === null) {
            return null;
        }

        return [
            'reply' => $first['name'].' next to '.$second['name'].":\n\n".$first['text']."\n\n".$second['text'],
            'question' => 'Compare '.$first['name'].' with '.$second['name'],
            'cards' => [$first['card'], $second['card']],
            'followups' => $this->presentation->choiceFollowups(),
        ];
    }

    /**
     * @param  Collection<int, Service>  $services
     */
    private function pick(Collection $services, ?int $floor, ?int $ceiling): ?Service
    {
        if ($services->isEmpty()) {
            return null;
        }

        $fitting = $services->filter(fn (Service $service): bool => $this->within($service, $floor, $ceiling));

        if ($fitting->isNotEmpty()) {
            return $floor !== null && $ceiling === null
                ? $fitting->sortBy('price')->first()
                : $fitting->sortByDesc('price')->first();
        }

        return $ceiling !== null
            ? $services->sortBy('price')->first()
            : $services->sortByDesc('price')->first();
    }

    private function within(Service $service, ?int $floor, ?int $ceiling): bool
    {
        $price = (float) $service->price;

        if ($floor !== null && $price < $floor) {
            return false;
        }

        return $ceiling === null || $price <= $ceiling;
    }

    /**
     * @return array{name: string, text: string, card: array{kind: string, name: string, price: string, url: string, cart_url: ?string}}|null
     */
    private function describe(string $reference): ?array
    {
        [$kind, $slug] = array_pad(explode(':', $reference, 2), 2, '');

        if ($kind === 'service') {
            $service = Service::query()
                ->where('is_active', true)
                ->where('is_listed', true)
                ->where('slug', $slug)
                ->first();

            if ($service === null) {
                return null;
            }

            $card = $this->presentation->serviceCard($service);
            $includes = $this->includes($service);

            return [
                'name' => $service->name,
                'card' => $card,
                'text' => implode("\n", array_filter([
                    '- **['.$service->name.']('.$card['url'].')** — **'.$card['price'].'**',
                    $service->short_description ? '  '.$service->short_description : null,
                    $includes === null ? null : '  Includes: '.$includes,
                ])),
            ];
        }

        if ($kind !== 'plan') {
            return null;
        }

        $plan = Plan::query()->active()->where('slug', $slug)->with('items.service')->first();

        if ($plan === null) {
            return null;
        }

        $card = $this->presentation->planCard($plan);
        $includes = $plan->items->pluck('service.name')->filter()->implode('; ');

        return [
            'name' => $plan->name,
            'card' => $card,
            'text' => implode("\n", array_filter([
                '- **['.$plan->name.']('.$card['url'].')** — **'.$card['price'].'**',
                $includes === '' ? null : '  Includes: '.$includes,
            ])),
        ];
    }

    private function includes(Service $service): ?string
    {
        $deliverables = is_array($service->details) ? ($service->details['deliverables'] ?? []) : [];

        if (! is_array($deliverables) || $deliverables === []) {
            return null;
        }

        $lines = array_values(array_filter($deliverables, 'is_string'));

        return $lines === [] ? null : implode('; ', $lines);
    }
}
