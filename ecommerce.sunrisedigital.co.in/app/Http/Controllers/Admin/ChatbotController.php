<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ChatbotEvent;
use App\Support\ChatbotUsageLimit;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class ChatbotController extends Controller
{
    /**
     * How the website assistant has done over the last 30 days, and the
     * questions it could not answer, so the team can teach it.
     */
    public function index(ChatbotUsageLimit $usageLimit): View
    {
        $since = now()->subDays(30);
        $counts = ChatbotEvent::query()
            ->where('created_at', '>=', $since)
            ->selectRaw('type, COUNT(*) as total')
            ->groupBy('type')
            ->pluck('total', 'type');

        $answered = (int) ($counts['answered'] ?? 0);
        $unanswered = (int) ($counts['unanswered'] ?? 0);

        return view('admin.chatbot.index', [
            'answered' => $answered,
            'unanswered' => $unanswered,
            'answerRate' => $answered + $unanswered > 0 ? round($answered / ($answered + $unanswered) * 100) : null,
            'handoffs' => (int) ($counts['handoff'] ?? 0),
            'quoteClicks' => (int) ($counts['quote'] ?? 0),
            'leads' => (int) ($counts['lead'] ?? 0),
            'helpful' => (int) ($counts['helpful'] ?? 0),
            'unhelpful' => (int) ($counts['unhelpful'] ?? 0),
            'calls' => (int) ($counts['call'] ?? 0),
            'geminiUsed' => $usageLimit->siteRepliesUsed(),
            'geminiLimit' => ChatbotUsageLimit::SITE_DAILY_REPLIES,
            'unansweredQuestions' => $this->groupedQuestions($since, 'unanswered'),
            'unhelpfulQuestions' => $this->groupedQuestions($since, 'unhelpful'),
        ]);
    }

    /**
     * @return Collection<int, ChatbotEvent>
     */
    private function groupedQuestions(CarbonInterface $since, string $type): Collection
    {
        return ChatbotEvent::query()
            ->where('type', $type)
            ->whereNotNull('question')
            ->where('created_at', '>=', $since)
            ->selectRaw('MIN(question) as question, COUNT(*) as asked, MAX(created_at) as last_asked_at')
            ->groupByRaw('LOWER(question)')
            ->orderByDesc('asked')
            ->limit(20)
            ->get();
    }
}
