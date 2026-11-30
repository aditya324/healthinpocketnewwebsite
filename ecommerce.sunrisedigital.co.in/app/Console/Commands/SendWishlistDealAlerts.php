<?php

namespace App\Console\Commands;

use App\Mail\WishlistDealMail;
use App\Models\WishlistItem;
use Illuminate\Console\Command;

class SendWishlistDealAlerts extends Command
{
    protected $signature = 'store:send-wishlist-deal-alerts';

    protected $description = 'Tell customers when a service on their wishlist goes on deal, once per deal.';

    public function handle(): int
    {
        $sent = 0;

        WishlistItem::query()
            ->with(['service', 'user'])
            ->each(function (WishlistItem $item) use (&$sent): void {
                $onDeal = $item->service?->isOnDeal() === true;

                if (! $onDeal) {
                    if ($item->deal_alerted_at !== null) {
                        $item->update(['deal_alerted_at' => null]);
                    }

                    return;
                }

                if ($item->deal_alerted_at === null && WishlistDealMail::deliver($item)) {
                    $item->update(['deal_alerted_at' => now()]);
                    $sent++;
                }
            });

        $this->info("Sent {$sent} wishlist deal alert(s).");

        return self::SUCCESS;
    }
}
