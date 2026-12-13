<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class VoiceApiTest extends TestCase
{
    use RefreshDatabase;

    private function upload(User $user, ?string $sessionId, ?UploadedFile $file)
    {
        $payload = array_filter(['session_id' => $sessionId, 'audio' => $file], fn ($v) => $v !== null);

        return $this->actingAs($user)->post('/api/ai/transcribe', $payload, ['Accept' => 'application/json']);
    }

    public function test_validation_order(): void
    {
        $user = User::factory()->create();
        $voice = $this->makeSession($user, 'voice_quick');
        $audio = UploadedFile::fake()->create('voice.webm', 10, 'audio/webm');

        $this->upload($user, null, $audio)->assertStatus(400);
        $this->upload($user, $voice->id, null)->assertStatus(400)->assertJson(['error' => 'Please record a voice note first.']);
        $this->upload($user, $voice->id, UploadedFile::fake()->create('big.webm', 11 * 1024, 'audio/webm'))->assertStatus(413);
    }

    public function test_text_session_is_not_a_voice_plan(): void
    {
        $user = User::factory()->create();
        $text = $this->makeSession($user);
        $this->upload($user, $text->id, UploadedFile::fake()->create('voice.webm', 10, 'audio/webm'))->assertStatus(403)->assertJson(['code' => 'VOICE_PLAN_REQUIRED']);
    }

    public function test_voice_limit_reached(): void
    {
        $user = User::factory()->create();
        $voice = $this->makeSession($user, 'voice_quick');
        for ($i = 0; $i < 5; $i++) {
            $voice->messages()->create(['user_id' => $user->id, 'role' => 'user', 'content' => "v{$i}", 'input_type' => 'voice_transcript']);
        }
        $this->upload($user, $voice->id, UploadedFile::fake()->create('voice.webm', 10, 'audio/webm'))->assertStatus(402)->assertJson(['code' => 'VOICE_LIMIT_REACHED']);
    }

    public function test_not_configured_returns_503_and_other_users_session_404(): void
    {
        $user = User::factory()->create();
        $voice = $this->makeSession($user, 'voice_quick');
        $this->upload($user, $voice->id, UploadedFile::fake()->create('voice.webm', 10, 'audio/webm'))
            ->assertStatus(503)->assertJson(['code' => 'VOICE_NOT_CONFIGURED', 'error' => 'Voice transcription is not configured on the server.']);

        $this->upload(User::factory()->create(), $voice->id, UploadedFile::fake()->create('voice.webm', 10, 'audio/webm'))->assertStatus(404);
    }

    public function test_tts_is_501_without_key(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->postJson('/api/ai/tts', ['text' => 'hello'])->assertStatus(501)->assertJson(['error' => 'TTS is not configured']);
    }
}
