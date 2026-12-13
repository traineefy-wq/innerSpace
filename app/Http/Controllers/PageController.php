<?php

namespace App\Http\Controllers;

use App\Services\PlanCatalog;
use App\Services\RazorpayService;
use App\Services\SiteMedia;
use App\Support\MoodInsights;
use App\Support\Plans;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PageController extends Controller
{
    public function landing(): View
    {
        $plans = collect(Plans::all())->map(fn ($plan, $key) => $plan + ['key' => $key, 'price' => Plans::formatRupees($plan['price_paise'])]);

        // An admin-assigned video (Site sections) wins over the built-in file / HERO_VIDEO_URL.
        $site = app(SiteMedia::class);
        $imageOnly = $site->heroMode() === 'image';
        $override = $imageOnly ? null : $site->video('hero_video');

        return view('welcome', [
            'plans' => $plans,
            'heroVideo' => $imageOnly ? null : ($override['url'] ?? self::heroVideoUrl()),
            'heroVideoMime' => $override['mime'] ?? 'video/mp4',
        ]);
    }

    /**
     * Background video for the landing hero, or null to keep the image hero.
     * A file at public/videos/hero-bg.mp4 wins; otherwise HERO_VIDEO_URL (config innerspace.hero_video_url).
     */
    public static function heroVideoUrl(): ?string
    {
        if (is_file(public_path('videos/hero-bg.mp4'))) {
            return asset('videos/hero-bg.mp4');
        }

        $url = trim((string) config('innerspace.hero_video_url'));

        return $url !== '' ? $url : null;
    }

    public function dashboard(Request $request): View
    {
        $user = $request->user();
        $sessions = $user->chatSessions()->orderByDesc('created_at')->orderByDesc('id')->limit(5)->get();
        $hasHistory = $sessions->isNotEmpty() || $user->moodCheckins()->exists();

        $hour = (int) now()->format('G');
        $greeting = $hour < 12 ? 'morning' : ($hour < 17 ? 'afternoon' : 'evening');

        return view('pages.dashboard', compact('user', 'sessions', 'hasHistory', 'greeting'));
    }

    public function mood(Request $request): View
    {
        // Optional ?topic= from a topic page; unknown values are ignored.
        $slug = $request->query('topic');
        $topic = is_string($slug) ? (ContentController::topics()[$slug]['title'] ?? null) : null;

        return view('pages.mood', ['emotions' => config('innerspace.emotions'), 'topic' => $topic]);
    }

    public function pricing(Request $request, RazorpayService $razorpay): View
    {
        $mood = $request->query('mood');
        $mood = is_string($mood) && preg_match('/^[0-9a-f-]{36}$/i', $mood) ? $mood : null;

        $plans = collect(Plans::all())->map(fn ($plan, $key) => $plan + [
            'key' => $key,
            'price' => Plans::formatRupees($plan['price_paise']),
            'limit_label' => Plans::limitLabel($plan),
            'popular' => $key === Plans::popularKey(),
        ])->values();

        return view('pages.pricing', [
            'plans' => $plans,
            'subscriptionPlans' => app(PlanCatalog::class)->subscriptions(),
            'mood' => $mood,
            'bypass' => $razorpay->isBypass(),
        ]);
    }

    public function session(Request $request, string $id): View
    {
        $session = SessionController::findOwned($request, $id);

        return view('pages.session', [
            'sessionId' => $session->id,
            'tools' => config('innerspace.tools'),
        ]);
    }

    public function summary(Request $request, string $sessionId): View
    {
        $user = $request->user();
        $session = SessionController::findOwned($request, $sessionId);
        $summary = $session->summary;
        $messageCount = $session->messages()->count();

        // Mood trend: this session's check-in vs the one before it (null when we cannot tell).
        $trend = MoodInsights::sessionTrend($session);

        return view('pages.summary', [
            'user' => $user,
            'session' => $session,
            'summary' => $summary,
            'messageCount' => $messageCount,
            'trend' => $trend['label'] ?? 'Not enough data',
            'actionPlan' => is_array($summary?->action_plan) && $summary->action_plan !== []
                ? $summary->action_plan
                : ['Try a 5-minute breathing exercise to reduce stress.', 'Write your thoughts in a journal to gain clarity.', 'Book another session to continue your progress.'],
        ]);
    }

    public function history(Request $request): View
    {
        $sessions = $request->user()->chatSessions()->with('summary')
            ->orderByDesc('created_at')->orderByDesc('id')->get();

        return view('pages.history', compact('sessions'));
    }

    public function insights(Request $request): View
    {
        $user = $request->user();
        $moods = $user->moodCheckins()->orderByDesc('created_at')->orderByDesc('id')->limit(30)->get();
        $sessionCount = $user->chatSessions()->orderByDesc('created_at')->limit(30)->get()->count();

        $frequency = MoodInsights::emotionFrequency($moods);

        return view('pages.insights', [
            'moodAvg' => $moods->isNotEmpty() ? number_format($moods->avg('mood_score'), 1) : '—',
            'sessionCount' => $sessionCount,
            'topEmotion' => $moods->first()?->emotions[0] ?? 'Not enough data',
            'checkins' => $moods->count(),
            'chart' => MoodInsights::chart($moods),
            'chartWidth' => MoodInsights::CHART_WIDTH,
            'chartHeight' => MoodInsights::CHART_HEIGHT,
            'gridScores' => [2, 4, 6, 8, 10],
            'frequency' => $frequency,
            'commonEmotion' => $frequency[0]['name'] ?? null,
        ]);
    }

    public function journal(): View
    {
        return view('pages.journal');
    }

    public function settings(Request $request): View
    {
        $user = $request->user();

        return view('pages.settings', [
            'user' => $user,
            'tones' => config('innerspace.tones'),
            'hours' => collect(config('innerspace.reminders.hours'))
                ->mapWithKeys(fn ($h) => [$h => now()->setTime($h, 0)->format('g:i A')])->all(),
            'prefs' => [
                'memory_enabled' => (bool) $user->memory_enabled,
                'ai_tone' => $user->ai_tone,
                'reminders_enabled' => (bool) $user->reminders_enabled,
                'reminder_hour' => (int) $user->reminder_hour,
            ],
        ]);
    }

    public function help(): View
    {
        return view('pages.help');
    }

    public function adminDenied(): View
    {
        return view('admin.denied');
    }

    public function legal(string $page): View
    {
        abort_unless(in_array($page, ['safety', 'privacy', 'terms', 'refund', 'disclaimer'], true), 404);

        return view('pages.'.$page, [
            'plans' => Plans::all(),
        ]);
    }
}
