@php $name = $user->firstName(); @endphp
<x-focus-layout title="Session summary" heading="Session summary" wide>
<div class="row g-4">
    <div class="col-lg-4">
        <div class="in-card h-100 d-flex align-items-center justify-content-center text-center" style="background: #f3e9d6;">
            <svg viewBox="0 0 288 288" style="width: 100%; max-width: 280px;" role="img" aria-label="Calm illustration of a person resting by a plant">
                <circle cx="144" cy="144" r="128" fill="#e8c98f" />
                <path d="M24 270c12-70 36-110 62-120" fill="none" stroke="#636A55" stroke-opacity=".6" stroke-width="22" stroke-linecap="round" />
                <path d="M264 270c-12-70-36-110-62-120" fill="none" stroke="#636A55" stroke-opacity=".6" stroke-width="22" stroke-linecap="round" />
                <path d="M82 262c0-48 26-80 62-80s62 32 62 80z" fill="#636A55" />
                <circle cx="144" cy="118" r="38" fill="#d6a07d" />
                <path d="M104 112c4-34 28-50 44-48 24 2 40 20 38 48-10-18-26-26-40-26s-30 8-42 26z" fill="#2c201c" />
                <path d="M40 270a52 40 0 0 1 104 0" fill="none" stroke="#8E714F" stroke-width="16" />
                <path d="M144 270a52 40 0 0 1 104 0" fill="none" stroke="#8E714F" stroke-width="16" />
            </svg>
        </div>
    </div>
    <div class="col-lg-8">
        <h2 class="in-title">Here’s your session <span>summary</span></h2>
        <p class="in-sub mb-4">You did great today, {{ $name }} 💚</p>

        <div class="row g-3 mb-4">
            <div class="col-6 col-md-3"><div class="in-stat"><x-icon name="lightbulb" /><p class="lbl">Top theme</p><p class="val">{{ $summary?->main_concern ?? 'Not captured' }}</p></div></div>
            <div class="col-6 col-md-3"><div class="in-stat"><x-icon name="smile" /><p class="lbl">Mood trend</p><p class="val">{{ $trend }}</p></div></div>
            <div class="col-6 col-md-3"><div class="in-stat"><x-icon name="timer" /><p class="lbl">Session length</p><p class="val">{{ \App\Support\SessionLimits::formatDuration($session->started_at, $session->ended_at) }}</p></div></div>
            <div class="col-6 col-md-3"><div class="in-stat"><x-icon name="message-circle" /><p class="lbl">Messages</p><p class="val">{{ $messageCount }} exchanged</p></div></div>
        </div>

        <x-card>
            <h2 class="mb-3">Key insight from our conversation</h2>
            <p>{{ $summary?->key_reflection ?? 'No summary was created for this session yet. End the session from the chat page to generate one.' }}</p>
        </x-card>
        @if ($summary?->follow_up_suggestion)
            <x-card>
                <h2 class="mb-3">For next time</h2>
                <p class="in-note mb-0" style="font-weight: 700;">{{ $summary->follow_up_suggestion }}</p>
            </x-card>
        @endif
        <x-card>
            <h2 class="mb-3">Suggested next steps</h2>
            <div class="row g-3">
                @foreach ($actionPlan as $i => $item)
                    <div class="col-md-4">
                        <div class="in-soft h-100">
                            <span class="score-badge mb-3" style="width: 34px; height: 34px; font-size: 14px;">{{ $i + 1 }}</span>
                            <p class="mb-0" style="font-size: 14px; line-height: 1.6;">{{ $item }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </x-card>
    </div>
</div>

<div class="in-card d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mt-2">
    <p class="mb-0"><x-icon name="check-circle" class="me-2" style="color: var(--accent-secondary-color);" /> Your sessions are private to your account. We never sell your data.</p>
    <div class="d-flex flex-wrap gap-2">
        <x-link-button href="{{ url('/dashboard') }}" variant="outline" size="sm">Dashboard</x-link-button>
        <x-link-button href="{{ url('/mood') }}" size="sm">Book Session</x-link-button>
    </div>
</div>
<p class="text-center mt-3" style="font-size: 13px;"><x-icon name="alert-triangle" class="me-1" /> Not a replacement for professional help. If you are in crisis, please contact emergency support.</p>
</x-focus-layout>
