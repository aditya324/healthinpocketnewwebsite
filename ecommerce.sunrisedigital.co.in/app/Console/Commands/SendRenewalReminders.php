<?php

namespace App\Console\Commands;

use App\Mail\RenewalReminderMail;
use App\Models\Subscription;
use App\Support\Razorpay;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Throwable;

class SendRenewalReminders extends Command
{
    protected $signature = 'store:send-renewal-reminders';

    protected $description = 'Email customers three days before a subscription renews.';

    public function handle(Razorpay $razorpay): int
    {
        $sent = 0;

        Subscription::query()
            ->where('status', 'active')
            ->whereNotNull('razorpay_subscription_id')
            ->each(function (Subscription $subscription) use ($razorpay, &$sent): void {
                try {
                    $chargeAt = $razorpay->fetchSubscription($subscription->razorpay_subscription_id)['charge_at'] ?? null;
                } catch (Throwable $exception) {
                    report($exception);

                    return;
                }

                if (! is_int($chargeAt)) {
                    return;
                }

                $renewsAt = CarbonImmutable::createFromTimestamp($chargeAt);

                if ($renewsAt->isPast() || $renewsAt->gt(now()->addDays(3)) || $subscription->renewal_reminded_for?->timestamp === $chargeAt) {
                    return;
                }

                if (RenewalReminderMail::deliver($subscription, $renewsAt)) {
                    $subscription->update(['renewal_reminded_for' => $renewsAt]);
                    $sent++;
                }
            });

        $this->info("Sent {$sent} renewal reminder(s).");

        return self::SUCCESS;
    }
}
