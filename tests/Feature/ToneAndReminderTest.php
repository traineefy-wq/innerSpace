<?php

namespace Tests\Feature;

use App\Mail\CheckinReminder;
use App\Models\MoodCheckin;
use App\Models\User;
use App\Services\ReminderService;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use OpenAI\Laravel\Facades\OpenAI;
use OpenAI\Resources\Chat;
use OpenAI\Responses\Chat\CreateResponse;
use Tests\TestCase;

class ToneAndReminderTest extends TestCase
{
    use RefreshDatabase;

    private function chatWithTone(string $tone): void
    {
        $this->useOpenAiKey();
        OpenAI::fake([CreateResponse::fake(['choices' => [['index' => 0, 'message' => ['role' => 'assistant', 'content' => 'ok'], 'finish_reason' => 'stop']]])]);
        $user = User::factory()->create(['ai_tone' => $tone]);
        $session = $this->makeSession($user);
        $this->actingAs($user)->postJson('/api/ai/chat', ['session_id' => $session->id, 'content' => 'hello'])->assertOk();
    }

    public function test_default_tone_leaves_the_base_prompt_unchanged(): void
    {
        $this->chatWithTone('gentle');
        OpenAI::assertSent(Chat::class, fn (string $m, array $p) => $p['messages'][0]['content'] === config('innerspace.wellness_system_prompt'));
    }

    public function test_practical_and_direct_tones_append_their_instruction_after_the_safety_prompt(): void
    {
        foreach (['practical', 'direct'] as $tone) {
            $this->chatWithTone($tone);
            $instruction = config("innerspace.tones.{$tone}.instruction");
            OpenAI::assertSent(Chat::class, fn (string $m, array $p) => str_starts_with($p['messages'][0]['content'], config('innerspace.wellness_system_prompt'))
                && str_contains($p['messages'][0]['content'], $instruction));
        }
    }

    public function test_direct_tone_never_allows_shaming_or_loosens_safety(): void
    {
        $instruction = config('innerspace.tones.direct.instruction');
        $this->assertStringContainsString('never blame, shame', $instruction);
        $this->assertStringContainsString('safety restrictions above still apply', $instruction);
    }

    public function test_crisis_message_is_the_same_whatever_the_tone(): void
    {
        $user = User::factory()->create(['ai_tone' => 'direct']);
        $session = $this->makeSession($user);
        $this->actingAs($user)->postJson('/api/ai/chat', ['session_id' => $session->id, 'content' => 'I want to end my life'])
            ->assertOk()->assertJson(['flagged' => true, 'reply' => config('innerspace.crisis_message')]);
    }

    public function test_profile_api_validates_and_saves_tone_and_reminder_settings(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->patchJson('/api/me', ['ai_tone' => 'practical', 'reminders_enabled' => true, 'reminder_hour' => 9])
            ->assertOk()->assertJsonPath('user.ai_tone', 'practical')->assertJsonPath('user.reminders_enabled', true)->assertJsonPath('user.reminder_hour', 9);

        $fresh = $user->fresh();
        $this->assertSame(['practical', true, 9], [$fresh->ai_tone, $fresh->reminders_enabled, $fresh->reminder_hour]);

        $this->actingAs($user)->patchJson('/api/me', ['ai_tone' => 'sarcastic'])->assertStatus(422);
        $this->actingAs($user)->patchJson('/api/me', ['reminder_hour' => 3])->assertStatus(422);
    }

    public function test_new_users_have_reminders_off_by_default(): void
    {
        $user = User::factory()->create();
        $fresh = $user->fresh();
        $this->assertFalse($fresh->reminders_enabled);
        $this->assertSame('gentle', $fresh->ai_tone);
        $this->assertSame(20, $fresh->reminder_hour);
    }

    public function test_settings_page_shows_tone_and_reminder_controls(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/settings')->assertOk()
            ->assertSee('How the AI talks to you')->assertSee('Practical')->assertSee('Direct')
            ->assertSee('Daily check-in reminder')->assertSee('8:00 AM')->assertSee('js/settings.js', false);
    }

    public function test_only_opted_in_users_at_their_hour_are_due(): void
    {
        $now = Carbon::parse('2026-12-11 20:00:00');
        $due = User::factory()->create(['reminders_enabled' => true, 'reminder_hour' => 20]);
        User::factory()->create(['reminders_enabled' => false, 'reminder_hour' => 20]);          // never opted in
        User::factory()->create(['reminders_enabled' => true, 'reminder_hour' => 9]);            // other hour
        User::factory()->create(['reminders_enabled' => true, 'reminder_hour' => 20, 'last_reminder_at' => $now->copy()->setTime(0, 5)]); // already today
        $checkedIn = User::factory()->create(['reminders_enabled' => true, 'reminder_hour' => 20]);
        $c = new MoodCheckin;
        $c->forceFill(['user_id' => $checkedIn->id, 'mood_score' => 6, 'emotions' => ['Calm'], 'is_safe_now' => true, 'created_at' => $now->copy()->setTime(8, 0)])->save();

        $ids = app(ReminderService::class)->dueUsers($now)->pluck('id')->all();

        $this->assertSame([$due->id], $ids);
    }

    public function test_user_reminded_yesterday_is_due_again_today(): void
    {
        $now = Carbon::parse('2026-12-11 20:00:00');
        $user = User::factory()->create(['reminders_enabled' => true, 'reminder_hour' => 20, 'last_reminder_at' => $now->copy()->subDay()]);
        $this->assertSame([$user->id], app(ReminderService::class)->dueUsers($now)->pluck('id')->all());
    }

    public function test_send_due_emails_once_and_marks_the_user(): void
    {
        Mail::fake();
        $now = Carbon::parse('2026-12-11 20:00:00');
        $user = User::factory()->create(['reminders_enabled' => true, 'reminder_hour' => 20]);

        $this->assertSame(1, app(ReminderService::class)->sendDue($now));
        $this->assertSame(0, app(ReminderService::class)->sendDue($now)); // same hour again: already reminded

        Mail::assertSent(CheckinReminder::class, 1);
        Mail::assertSent(CheckinReminder::class, fn ($m) => $m->hasTo($user->email));
        $this->assertNotNull($user->fresh()->last_reminder_at);
    }

    public function test_reminder_email_is_neutral_and_has_a_working_unsubscribe_link(): void
    {
        $user = User::factory()->create(['name' => 'Asha Rao', 'reminders_enabled' => true]);
        $mail = new CheckinReminder($user);

        $this->assertSame('Your InnerSpace check-in', $mail->envelope()->subject);
        $mail->assertSeeInHtml('Hi Asha');
        $mail->assertSeeInHtml('112');
        $mail->assertSeeInText($mail->unsubscribeUrl());
        $this->assertArrayHasKey('List-Unsubscribe', $mail->headers()->text);

        $url = $mail->unsubscribeUrl();
        $this->get($url)->assertOk()->assertSee('Turn off check-in reminders?');
        $this->assertTrue($user->fresh()->reminders_enabled, 'GET must only ask for confirmation');

        $this->post($url)->assertOk()->assertSee('Reminders are off');
        $this->assertFalse($user->fresh()->reminders_enabled);
    }

    public function test_unsubscribe_requires_a_valid_signature(): void
    {
        $user = User::factory()->create(['reminders_enabled' => true]);
        $this->get("/reminders/unsubscribe/{$user->id}")->assertForbidden();
        $this->post("/reminders/unsubscribe/{$user->id}")->assertForbidden();

        $other = User::factory()->create(['reminders_enabled' => true]);
        $signedForOther = URL::signedRoute('reminders.unsubscribe', ['user' => $other->id]);
        $tampered = str_replace("/{$other->id}?", "/{$user->id}?", $signedForOther);
        $this->post($tampered)->assertForbidden();
        $this->assertTrue($user->fresh()->reminders_enabled);
    }

    public function test_reminders_command_is_scheduled_hourly(): void
    {
        $events = collect(app(Schedule::class)->events())
            ->filter(fn ($e) => str_contains($e->command, 'reminders:send'));
        $this->assertCount(1, $events);
        $this->assertSame('0 * * * *', $events->first()->expression);
    }
}
