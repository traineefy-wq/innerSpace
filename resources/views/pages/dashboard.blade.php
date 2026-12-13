@php
$moods = [['😊', 'Great'], ['🙂', 'Good'], ['😐', 'Okay'], ['🙁', 'Not good'], ['😣', 'Awful']];
$first = $user->firstName();
@endphp
<x-app-layout active="Dashboard" heading="Dashboard">
    <div class="d-flex flex-wrap align-items-start justify-content-between gap-3 mb-4">
        <div>
            <p class="mb-2" style="font-weight: 600;">Good {{ $greeting }}, {{ $first }} 🌿</p>
            <h2 class="in-title">{{ $hasHistory ? 'Welcome back to your calm space' : 'Welcome to your calm space' }}</h2>
            <p class="in-sub mb-0">I’m here to listen, support and guide you whenever you need.</p>
        </div>
        <div class="d-flex align-items-center gap-3">
            <span class="in-pill">Free Plan</span>
            <span class="score-badge" style="width: 48px; height: 48px;">{{ mb_strtoupper(mb_substr($first, 0, 1)) }}</span>
        </div>
    </div>

    <x-card>
        <h2>How are you feeling today?</h2>
        <p class="mb-4">Your feelings matter. Let’s start with a quick check-in.</p>
        <div class="row g-3">
            @foreach ($moods as [$emoji, $label])
                <div class="col">
                    <a href="{{ url('/mood') }}" class="pick-card"><span class="emoji">{{ $emoji }}</span><span class="name">{{ $label }}</span></a>
                </div>
            @endforeach
        </div>
    </x-card>

    <div class="row">
        <div class="col-lg-6">
            <x-card class="h-100">
                <h2>Start a new session</h2>
                <p class="my-3">Talk about what’s on your mind and get supportive AI guidance.</p>
                <x-link-button href="{{ url('/mood') }}">Start Session</x-link-button>
            </x-card>
        </div>
        <div class="col-lg-6">
            <x-card class="h-100">
                <h2>Recent sessions</h2>
                @if ($sessions->isNotEmpty())
                    <div class="my-3">
                        @foreach ($sessions->take(2) as $s)
                            <div class="in-soft mb-2" style="padding: 14px 18px;">
                                <p class="mb-1 text-capitalize" style="font-weight: 700; color: var(--primary-color);">{{ str_replace('_', ' ', $s->session_type) }}</p>
                                <p class="mb-0" style="font-size: 13px;"><x-icon name="calendar-days" /> {{ $s->created_at->format('j M Y, g:i A') }} · {{ \App\Support\SessionLimits::formatDuration($s->started_at, $s->ended_at) }}</p>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="my-3">No recent sessions yet. Start your first session, and we will see you here.</p>
                @endif
                <x-link-button href="{{ url('/history') }}" variant="outline">View History</x-link-button>
            </x-card>
        </div>
    </div>

    <div class="quote-card">
        <p>“Small steps every day lead to big changes over time.”</p>
        <span style="font-size: 13px; font-weight: 700;">— Unknown</span>
    </div>
</x-app-layout>
