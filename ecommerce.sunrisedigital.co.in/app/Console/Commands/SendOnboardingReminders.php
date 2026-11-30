<?php

namespace App\Console\Commands;

use App\Mail\OnboardingReminderMail;
use App\Models\Order;
use Illuminate\Console\Command;

class SendOnboardingReminders extends Command
{
    protected $signature = 'store:send-onboarding-reminders';

    protected $description = 'Remind customers who have not answered their onboarding questions two days after paying.';

    public function handle(): int
    {
        $sent = 0;

        Order::query()
            ->pendingOnboarding()
            ->whereNull('onboarding_reminded_at')
            ->where('created_at', '<=', now()->subDays(2))
            ->each(function (Order $order) use (&$sent): void {
                if (OnboardingReminderMail::deliver($order)) {
                    $order->update(['onboarding_reminded_at' => now()]);
                    $sent++;
                }
            });

        $this->info("Sent {$sent} onboarding reminder(s).");

        return self::SUCCESS;
    }
}
