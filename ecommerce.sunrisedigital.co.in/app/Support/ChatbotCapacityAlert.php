<?php

namespace App\Support;

use App\Mail\ChatbotCapacityMail;
use Illuminate\Support\Facades\Cache;
use Throwable;

class ChatbotCapacityAlert
{
    /**
     * Emails the team once a day when Gemini replies cross 80% of the site cap.
     */
    public function notifyIfClose(ChatbotUsageLimit $usage): void
    {
        try {
            if (! $usage->nearCapacity()) {
                return;
            }

            $key = 'chatbot-capacity-alert:'.now()->toDateString();

            if (! Cache::add($key, true, now()->endOfDay())) {
                return;
            }

            if (! ChatbotCapacityMail::deliver($usage->siteRepliesUsed(), ChatbotUsageLimit::SITE_DAILY_REPLIES)) {
                Cache::forget($key);
            }
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
