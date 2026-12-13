<x-app-layout active="Insights" heading="Wellness insights">
    <h2 class="in-title">Wellness insights</h2>
    <p class="in-sub mb-4">Simple trends from your check-ins and sessions.</p>
    <div class="row g-3 mb-4">
        <div class="col-md-6 col-xl-3"><div class="in-stat"><x-icon name="heart-pulse" /><p class="num">{{ $moodAvg }}</p><p class="lbl mb-0">Avg mood</p></div></div>
        <div class="col-md-6 col-xl-3"><div class="in-stat"><x-icon name="message-circle" /><p class="num">{{ $sessionCount }}</p><p class="lbl mb-0">Sessions</p></div></div>
        <div class="col-md-6 col-xl-3"><div class="in-stat"><x-icon name="bar-chart" /><p class="num" style="font-size: 22px;">{{ $topEmotion }}</p><p class="lbl mb-0">Latest emotion</p></div></div>
        <div class="col-md-6 col-xl-3"><div class="in-stat"><x-icon name="trending-up" /><p class="num">{{ $checkins }}</p><p class="lbl mb-0">Check-ins</p></div></div>
    </div>

    <x-card>
        <h2>Mood over time</h2>
        <p class="mb-3" style="font-size: 14px;">Your last {{ $checkins }} {{ \Illuminate\Support\Str::plural('check-in', $checkins) }}. Higher means you rated your mood higher.</p>
        @if ($checkins === 0)
            <p class="mb-3">No check-ins yet. Your mood line will appear here after your first one.</p>
        @else
            <svg viewBox="0 0 {{ $chartWidth }} {{ $chartHeight }}" style="width: 100%; height: auto; display: block;" role="img"
                 aria-label="Line chart of your mood scores from 1 to 10 across {{ $checkins }} check-ins">
                @foreach ($gridScores as $g)
                    @php $gy = \App\Support\MoodInsights::yFor($g); @endphp
                    <line x1="32" x2="{{ $chartWidth - 32 }}" y1="{{ $gy }}" y2="{{ $gy }}" stroke="#e3e6dc" stroke-width="1" />
                    <text x="24" y="{{ $gy + 4 }}" text-anchor="end" font-size="11" fill="#7a806f">{{ $g }}</text>
                @endforeach
                @if (count($chart['points']) > 1)
                    <path d="{{ $chart['path'] }}" fill="none" stroke="#636A55" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round" />
                @endif
                @foreach ($chart['points'] as $i => $p)
                    <circle cx="{{ $p['x'] }}" cy="{{ $p['y'] }}" r="4.5" fill="#636A55" stroke="#fff" stroke-width="2"><title>{{ $p['date'] }}: {{ $p['score'] }}/10</title></circle>
                    @if ($i === 0 || $i === count($chart['points']) - 1)
                        <text x="{{ $p['x'] }}" y="{{ $chartHeight - 8 }}" text-anchor="{{ $i === 0 && count($chart['points']) > 1 ? 'start' : (count($chart['points']) === 1 ? 'middle' : 'end') }}" font-size="11" fill="#7a806f">{{ $p['date'] }}</text>
                    @endif
                @endforeach
            </svg>
        @endif
    </x-card>

    <x-card>
        <h2>Feelings you pick most</h2>
        @if (count($frequency) === 0)
            <p class="mt-3 mb-0">Pick a few feelings in your next check-in and they will be counted here.</p>
        @else
            <div class="mt-3">
                @foreach ($frequency as $row)
                    <div class="d-flex align-items-center gap-3 mb-2">
                        <span style="width: 110px; font-weight: 600; color: var(--primary-color);">{{ $row['name'] }}</span>
                        <div class="flex-grow-1" style="background: #eef0e8; border-radius: 999px; height: 10px;" role="img" aria-label="{{ $row['name'] }}: {{ $row['count'] }} of your check-ins">
                            <div style="width: {{ $row['pct'] }}%; background: var(--accent-color); border-radius: 999px; height: 10px;"></div>
                        </div>
                        <span style="width: 28px; text-align: right; font-size: 13px;">{{ $row['count'] }}</span>
                    </div>
                @endforeach
            </div>
        @endif
    </x-card>

    <x-card>
        <h2>Recommendation</h2>
        @if ($checkins >= 3 && $commonEmotion)
            <p class="my-3">“{{ $commonEmotion }}” shows up most in your recent check-ins. Notice when it appears, and bring that into your next session so you can look at it together. These are simple reflections, not a diagnosis.</p>
        @else
            <p class="my-3">Use mood check-in before each session. After a few check-ins, this page will show more useful emotional patterns.</p>
        @endif
        <x-link-button href="{{ url('/mood') }}" variant="outline">New Check-in</x-link-button>
    </x-card>
</x-app-layout>
