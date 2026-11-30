<?php

namespace App\Support;

use App\Exceptions\ChatbotLimitReached;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Facades\RateLimiter;

class ChatbotUsageLimit
{
    public function __construct(private ChatbotCapacityAlert $capacityAlert) {}

    public const SESSION_KEY = 'chatbot.conversation';

    public const SESSION_MESSAGES = 30;

    public const VISITOR_DAILY_REPLIES = 20;

    public const SITE_DAILY_REPLIES = 200;

    public const SESSION_REPLY = 'This chat has reached its message limit. Start a new chat with the reset button, or use the support form or WhatsApp.';

    public const DAILY_REPLY = 'Daily chat limit reached. Please try again tomorrow, or use the support form or WhatsApp.';

    private const DAY_IN_SECONDS = 86400;

    private const SITE_KEY = 'chatbot-site';

    /**
     * Whether this chat has already used its messages. The browser sends a
     * conversation ID that changes when the visitor starts a new chat.
     */
    public function sessionIsFull(Session $session, string $conversation): bool
    {
        $counter = $session->get(self::SESSION_KEY);

        return ($counter['conversation'] ?? null) === $conversation
            && ($counter['count'] ?? 0) >= self::SESSION_MESSAGES;
    }

    public function countSessionMessage(Session $session, string $conversation): void
    {
        $counter = $session->get(self::SESSION_KEY);
        $count = ($counter['conversation'] ?? null) === $conversation ? (int) ($counter['count'] ?? 0) : 0;

        $session->put(self::SESSION_KEY, ['conversation' => $conversation, 'count' => $count + 1]);
    }

    /**
     * Counts one Gemini-answered message against the visitor's daily allowance and
     * the site-wide daily allowance. Catalog answers never reach this method.
     *
     * @throws ChatbotLimitReached
     */
    public function reserveGeminiReply(string $visitor): void
    {
        $visitorKey = 'chatbot-visitor:'.$visitor;

        if (RateLimiter::tooManyAttempts($visitorKey, self::VISITOR_DAILY_REPLIES)
            || RateLimiter::tooManyAttempts(self::SITE_KEY, self::SITE_DAILY_REPLIES)) {
            throw new ChatbotLimitReached(self::DAILY_REPLY);
        }

        RateLimiter::hit($visitorKey, self::DAY_IN_SECONDS);
        RateLimiter::hit(self::SITE_KEY, self::DAY_IN_SECONDS);
        $this->capacityAlert->notifyIfClose($this);
    }

    public function siteRepliesUsed(): int
    {
        return RateLimiter::attempts(self::SITE_KEY);
    }

    public function nearCapacity(): bool
    {
        return $this->siteRepliesUsed() >= self::alertThreshold();
    }

    public static function alertThreshold(): int
    {
        return (int) floor(self::SITE_DAILY_REPLIES * 0.8);
    }
}
