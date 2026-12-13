<?php

namespace Tests\Feature;

use App\Http\Controllers\ContentController;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContentPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_category_has_a_topic_page_with_unique_meta_and_safety_footer(): void
    {
        $topics = ContentController::topics();
        $this->assertCount(count(config('innerspace.categories')), $topics);

        foreach ($topics as $slug => $topic) {
            $this->get("/topics/{$slug}")->assertOk()
                ->assertSee($topic['headline'])
                ->assertSee('<meta name="description"', false)
                ->assertSee("/mood?topic={$slug}", false)
                ->assertSee('not therapy, medical advice or emergency support')
                ->assertSee('112');
        }
        $this->assertSame('work-stress', ContentController::slugFor('work_stress'));
    }

    public function test_topic_index_lists_all_topics_and_unknown_slug_is_404(): void
    {
        $res = $this->get('/topics')->assertOk();
        foreach (config('innerspace.categories') as $c) {
            $res->assertSee($c['title']);
        }
        $this->get('/topics/not-a-topic')->assertNotFound();
    }

    public function test_topic_copy_stays_non_clinical(): void
    {
        $text = strtolower(json_encode(config('innerspace.topic_pages')).json_encode(config('innerspace.exercises')));
        foreach (['therapist', 'diagnos', 'cure', 'clinical', 'disorder', 'treat '] as $word) {
            $this->assertStringNotContainsString($word, $text, "banned wellness-framing word: {$word}");
        }
    }

    public function test_exercise_pages_render_for_guests(): void
    {
        $this->get('/exercises')->assertOk()->assertSee('One-minute breathing')->assertSee('5-4-3-2-1 grounding')->assertSee('Thought journaling');

        $this->get('/exercises/breathing')->assertOk()->assertSee('breathingExercise', false)->assertSee('js/exercises.js', false);
        $this->get('/exercises/grounding')->assertOk()->assertSee('groundingExercise', false)->assertSee('Name 5 things you can see.');
        $this->get('/exercises/thought-journal')->assertOk()->assertSee('thoughtJournal', false)->assertSee('stays on this device', false);
        $this->get('/exercises/nope')->assertNotFound();
    }

    public function test_helplines_page_leads_with_112_and_lists_every_line(): void
    {
        $res = $this->get('/helplines')->assertOk()->assertSee('href="tel:112"', false);
        foreach (config('innerspace.helplines') as $line) {
            $res->assertSee($line['name'])->assertSee('href="tel:'.$line['tel'].'"', false);
        }
        $this->assertSame('112', config('innerspace.helplines.0.number'));
        $res->assertSee('Numbers and opening hours can change');
    }

    public function test_helpline_numbers_are_well_formed_in_config(): void
    {
        foreach (config('innerspace.helplines') as $line) {
            $this->assertMatchesRegularExpression('/^\+?\d{3,13}$/', $line['tel'], $line['name']);
            $this->assertNotSame('', trim($line['for']));
        }
    }

    public function test_landing_and_nav_link_to_new_pages(): void
    {
        $this->get('/')->assertOk()->assertSee('/topics/work-stress', false)->assertSee('/exercises', false)->assertSee('/helplines', false);
    }

    public function test_mood_page_shows_topic_banner_only_for_known_topics(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/mood?topic=sleep-worry')->assertOk()->assertSee('Sleep Worry');
        $this->actingAs($user)->get('/mood?topic=<script>')->assertOk()->assertDontSee('You are here about');
    }
}
