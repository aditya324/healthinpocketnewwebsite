<?php

namespace App\Support;

use App\Models\Coupon;
use Illuminate\Support\Collection;

class PublicCoupons
{
    /**
     * @var Collection<int, Coupon>|null
     */
    private ?Collection $available = null;

    /**
     * Active coupons the store has chosen to announce, that still have uses left.
     * Private codes stay out of the assistant.
     *
     * @return Collection<int, Coupon>
     */
    public function available(): Collection
    {
        if ($this->available !== null) {
            return $this->available;
        }

        $this->available = Coupon::query()
            ->where('is_active', true)
            ->where('is_public', true)
            ->withCount('uses')
            ->orderBy('code')
            ->get()
            ->filter(fn (Coupon $coupon): bool => $coupon->uses_count < (int) $coupon->usage_limit)
            ->values();

        return $this->available;
    }

    /**
     * Guidance for the model. Always present, so a missing code is not invented.
     */
    public function forPrompt(): string
    {
        $coupons = $this->available();

        if ($coupons->isEmpty()) {
            return 'PUBLIC COUPONS: none. If a visitor asks for a discount code, say there is no public coupon to share and do not invent one.';
        }

        $lines = $coupons
            ->map(fn (Coupon $coupon): string => '- '.$coupon->code.': '.$coupon->label().' off')
            ->implode("\n");

        return "PUBLIC COUPONS (mention a code only when the visitor asks about a discount, a deal, or a price. Never invent a code or a discount that is not listed here):\n".$lines;
    }

    /**
     * One sentence for a price-list reply, or null when nothing is public.
     */
    public function sentence(string $language): ?string
    {
        $coupon = $this->available()->first();

        if ($coupon === null) {
            return null;
        }

        $code = $coupon->code;
        $label = $coupon->label();

        return match ($language) {
            ChatLanguage::HINDI => 'चेकआउट पर कोड **'.$code.'** से '.$label.' की छूट मिलती है।',
            ChatLanguage::HINGLISH => 'Checkout par code **'.$code.'** se '.$label.' off milta hai.',
            default => 'You can use the code **'.$code.'** for '.$label.' off at checkout.',
        };
    }
}
