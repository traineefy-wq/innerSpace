<?php

namespace Tests\Feature;

use App\Models\MoodCheckin;
use App\Models\User;
use App\Support\MoodInsights;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InsightsTest extends TestCase
{
    use RefreshDatabase;

    private function checkin(User $user, int $score, array $emotions, string $at): MoodCheckin
    {
        $c = new MoodCheckin;
        $c->forceFill(['user_id' => $user->id, 'mood_score' => $score, 'emotions' => $emotions, 'is_safe_now' => true, 'created_at' => $at])->save();

        return $c;
    }

    public function test_chart_is_chronological_and_scales_scores(): void
    {
        $user = User::factory()->create();
        $this->checkin($user, 10, ['Calm'], '2026-01-02 10:00:00');
        $this->checkin($user, 1, ['Sad'], '2026-01-01 10:00:00');

        $chart = MoodInsights::chart($user->moodCheckins()->get());

        $this->assertSame([1, 10], array_column($chart['points'], 'score'));
        $this->assertSame(MoodInsights::yFor(1), $chart['points'][0]['y']);
        $this->assertSame(MoodInsights::yFor(10), $chart['points'][1]['y']);
        $this->assertGreaterThan($chart['points'][1]['y'], $chart['points'][0]['y']); // low score sits lower on screen
        $this->assertStringStartsWith('M', $chart['path']);
    }

    public function test_chart_handles_zero_and_one_checkin(): void
    {
        $this->assertSame(['points' => [], 'path' => ''], MoodInsights::chart(collect()));

        $user = User::factory()->create();
        $this->checkin($user, 5, ['Okay'], '2026-01-01 10:00:00');
        $chart = MoodInsights::chart($user->moodCheckins()->get());
        $this->assertCount(1, $chart['points']);
        $this->assertEquals(MoodInsights::CHART_WIDTH / 2, $chart['points'][0]['x']);
    }

    public function test_emotion_frequency_ranks_by_count_then_name(): void
    {
        $user = User::factory()->create();
        $this->checkin($user, 5, ['Stressed', 'Tired'], '2026-01-01 10:00:00');
        $this->checkin($user, 6, ['Stressed', 'Anxious'], '2026-01-02 10:00:00');
        $this->checkin($user, 4, ['Stressed'], '2026-01-03 10:00:00');

        $rows = MoodInsights::emotionFrequency($user->moodCheckins()->get());

        $this->assertSame(['Stressed', 'Anxious', 'Tired'], array_column($rows, 'name'));
        $this->assertSame([3, 1, 1], array_column($rows, 'count'));
        $this->assertSame(100, $rows[0]['pct']);
        $this->assertSame(33, $rows[1]['pct']);
    }

    public function test_session_trend_compares_session_checkin_with_the_one_before(): void
    {
        $user = User::factory()->create();
        $this->checkin($user, 4, ['Sad'], '2026-01-01 10:00:00');
        $now = $this->checkin($user, 7, ['Calm'], '2026-01-02 10:00:00');
        $session = $this->makeSession($user, 'text_quick', ['mood_checkin_id' => $now->id]);

        $trend = MoodInsights::sessionTrend($session->fresh());
        $this->assertSame(3, $trend['delta']);
        $this->assertSame('Up 3 since last check-in', $trend['label']);
    }

    public function test_session_trend_is_null_without_linked_or_earlier_checkin(): void
    {
        $user = User::factory()->create();
        $this->assertNull(MoodInsights::sessionTrend($this->makeSession($user)->fresh()));

        $only = $this->checkin($user, 7, ['Calm'], '2026-01-02 10:00:00');
        $this->assertNull(MoodInsights::sessionTrend($this->makeSession($user, 'text_quick', ['mood_checkin_id' => $only->id])->fresh()));
    }

    public function test_trend_label_covers_up_down_and_same(): void
    {
        $this->assertSame('Down 2 since last check-in', MoodInsights::trendLabel(-2));
        $this->assertSame('Same as last check-in', MoodInsights::trendLabel(0));
    }

    public function test_insights_page_renders_chart_and_empty_state(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/insights')->assertOk()->assertSee('No check-ins yet');

        $this->checkin($user, 6, ['Stressed', 'Tired'], '2026-01-01 10:00:00');
        $this->checkin($user, 8, ['Stressed'], '2026-01-02 10:00:00');
        $this->checkin($user, 7, ['Stressed'], '2026-01-03 10:00:00');
        $this->actingAs($user)->get('/insights')->assertOk()
            ->assertSee('Mood over time')->assertSee('<svg', false)->assertSee('Feelings you pick most')
            ->assertSee('“Stressed” shows up most', false);
    }

    public function test_summary_page_shows_trend_and_no_fake_placeholders(): void
    {
        $user = User::factory()->create();
        $this->checkin($user, 4, ['Sad'], '2026-01-01 10:00:00');
        $now = $this->checkin($user, 6, ['Calm'], '2026-01-02 10:00:00');
        $session = $this->makeSession($user, 'text_quick', ['status' => 'completed', 'mood_checkin_id' => $now->id]);

        $this->actingAs($user)->get("/summary/{$session->id}")->assertOk()
            ->assertSee('Up 2 since last check-in')
            ->assertDontSee('progress over perfection')
            ->assertDontSee('encrypted and never shared');
    }
}
