<?php

namespace App\Support;

use App\Models\Plan;
use App\Models\Service;
use Illuminate\Support\Collection;

class ChatbotPresentation
{
    /**
     * A reply that names more packages than this is a list, not a recommendation,
     * so it stays as text instead of a stack of cards.
     */
    private const CARD_LIMIT = 3;

    public function __construct(private ChatLanguage $language) {}

    /**
     * Cards for packages named in the reply, and the next questions to offer.
     *
     * @return array{cards: list<array{kind: string, name: string, price: string, url: string, cart_url: ?string}>, followups: list<array{label: string, action: string}>}
     */
    public function forReply(string $message, string $reply): array
    {
        $language = $this->language->detect($message);
        $cards = $this->mentionedIn($reply);

        return [
            'cards' => $cards,
            'followups' => $this->followups($reply, $language, $cards),
        ];
    }

    /**
     * @return list<array{label: string, action: string}>
     */
    public function choiceFollowups(string $language = ChatLanguage::ENGLISH): array
    {
        return [
            $this->chip($language, 'finder', 'Help me choose', 'मेरे लिए पैकेज चुनो', 'Mere liye package chuno'),
            $this->chip($language, 'compare', 'Compare two packages', 'दो पैकेज की तुलना करें', 'Do packages compare karo'),
            $this->chip($language, 'ask', 'How do I get a custom quote?', 'कस्टम कोट कैसे मिलेगा?', 'Custom quote kaise milega?'),
        ];
    }

    /**
     * @return array{kind: string, name: string, price: string, url: string, cart_url: ?string}
     */
    public function serviceCard(Service $service): array
    {
        return [
            'kind' => 'service',
            'name' => $service->name,
            'price' => $service->money($service->price).($service->billingLabel() ?? ''),
            'url' => route('services.show', $service),
            'cart_url' => route('cart.store', $service),
        ];
    }

    /**
     * @return array{kind: string, name: string, price: string, url: string, cart_url: null}
     */
    public function planCard(Plan $plan): array
    {
        $price = '₹'.number_format((float) $plan->monthly_price, 0, '.', ',').'/month';

        if ((float) $plan->yearly_price > 0) {
            $price .= ' or ₹'.number_format((float) $plan->yearly_price, 0, '.', ',').'/year';
        }

        return [
            'kind' => 'plan',
            'name' => $plan->name,
            'price' => $price,
            'url' => route('packages.show', $plan),
            'cart_url' => null,
        ];
    }

    /**
     * @param  list<array{kind: string, name: string, price: string, url: string, cart_url: ?string}>  $cards
     * @return list<array{label: string, action: string}>
     */
    private function followups(string $reply, string $language, array $cards): array
    {
        if ($this->isPriceList($reply)) {
            return [
                $this->chip($language, 'finder', 'Help me choose', 'मेरे लिए पैकेज चुनो', 'Mere liye package chuno'),
                $this->chip($language, 'ask', 'Which package suits a startup?', 'स्टार्टअप के लिए कौन सा पैकेज सही है?', 'Startup ke liye kaunsa package sahi hai?'),
                $this->chip($language, 'compare', 'Compare two packages', 'दो पैकेज की तुलना करें', 'Do packages compare karo'),
            ];
        }

        if (count($cards) === 1) {
            $name = $cards[0]['name'];

            return [
                $this->chip(
                    $language,
                    'ask',
                    'What is included in '.$name.'?',
                    $name.' में क्या शामिल है?',
                    $name.' mein kya included hai?',
                ),
                $this->chip($language, 'compare', 'Compare this with another package', 'इसकी दूसरे पैकेज से तुलना करें', 'Isko doosre package se compare karo'),
                $this->chip($language, 'ask', 'How do I get a custom quote?', 'कस्टम कोट कैसे मिलेगा?', 'Custom quote kaise milega?'),
            ];
        }

        return $this->choiceFollowups($language);
    }

    /**
     * @return array{label: string, action: string}
     */
    private function chip(string $language, string $action, string $english, string $hindi, string $hinglish): array
    {
        $label = match ($language) {
            ChatLanguage::HINDI => $hindi,
            ChatLanguage::HINGLISH => $hinglish,
            default => $english,
        };

        return ['label' => $label, 'action' => $action];
    }

    private function isPriceList(string $reply): bool
    {
        return str_contains($reply, 'current packages and prices')
            || str_contains($reply, 'current packages aur prices')
            || str_contains($reply, 'मौजूदा पैकेज');
    }

    /**
     * @return list<array{kind: string, name: string, price: string, url: string, cart_url: ?string}>
     */
    private function mentionedIn(string $reply): array
    {
        if ($reply === '') {
            return [];
        }

        $found = [];

        foreach ($this->catalog() as $item) {
            $position = $this->position($reply, $item['name'], $item['url']);

            if ($position === null) {
                continue;
            }

            $found[] = ['position' => $position, 'card' => $item['card']];
        }

        if (count($found) > self::CARD_LIMIT) {
            return [];
        }

        usort($found, fn (array $left, array $right): int => $left['position'] <=> $right['position']);

        return array_map(fn (array $item): array => $item['card'], $found);
    }

    private function position(string $reply, string $name, string $url): ?int
    {
        $nameAt = mb_strlen($name) >= 4 ? mb_stripos($reply, $name) : false;
        $urlAt = strpos($reply, $url);
        $positions = [];

        if ($nameAt !== false) {
            $positions[] = $nameAt;
        }

        if ($urlAt !== false) {
            $positions[] = $urlAt;
        }

        return $positions === [] ? null : min($positions);
    }

    /**
     * @return Collection<int, array{name: string, url: string, card: array{kind: string, name: string, price: string, url: string, cart_url: ?string}}>
     */
    private function catalog(): Collection
    {
        $services = Service::query()
            ->where('is_active', true)
            ->where('is_listed', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->map(fn (Service $service): array => [
                'name' => $service->name,
                'url' => route('services.show', $service),
                'card' => $this->serviceCard($service),
            ]);

        $plans = Plan::query()
            ->active()
            ->get()
            ->map(fn (Plan $plan): array => [
                'name' => $plan->name,
                'url' => route('packages.show', $plan),
                'card' => $this->planCard($plan),
            ]);

        return $services->concat($plans)->values();
    }
}
