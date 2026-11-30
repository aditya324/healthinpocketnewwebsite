<?php

namespace App\Console\Commands;

use App\Mail\QuoteFollowUpMail;
use App\Models\Order;
use App\Models\Quote;
use Illuminate\Console\Command;

class SendQuoteFollowUps extends Command
{
    protected $signature = 'store:send-quote-follow-ups';

    protected $description = 'Send one reminder for quotes that were priced three days ago and are still unpaid.';

    public function handle(): int
    {
        $sent = 0;

        Quote::query()
            ->where('status', 'replied')
            ->whereNotNull('quoted_price')
            ->whereNotNull('pay_token')
            ->whereNull('follow_up_sent_at')
            ->where('updated_at', '<=', now()->subDays(3))
            ->whereDoesntHave('orders', fn ($orders) => $orders->whereIn('status', Order::settledStatuses()))
            ->each(function (Quote $quote) use (&$sent): void {
                if (QuoteFollowUpMail::deliver($quote)) {
                    $quote->update(['follow_up_sent_at' => now()]);
                    $sent++;
                }
            });

        $this->info("Sent {$sent} quote follow-up(s).");

        return self::SUCCESS;
    }
}
