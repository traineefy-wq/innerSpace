<x-app-layout active="History" heading="Session history">
    <h2 class="in-title">Your session history</h2>
    <p class="in-sub mb-4">Review your previous reflections, summaries, and progress.</p>
    @forelse ($sessions as $session)
        <x-card class="tight">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                <div>
                    <h3 class="text-capitalize mb-2"><x-icon name="message-circle" class="me-2" style="color: var(--accent-color);" />{{ str_replace('_', ' ', $session->session_type) }}</h3>
                    <p class="mb-1" style="font-size: 14px;"><x-icon name="calendar-days" class="me-1" /> {{ $session->created_at->format('j M Y, g:i A') }}</p>
                    <p class="mb-1" style="font-size: 14px;">Duration: <b style="color: var(--primary-color);">{{ \App\Support\SessionLimits::formatDuration($session->started_at, $session->ended_at) }}</b></p>
                    <p class="mb-0" style="font-size: 14px;">Status: <b class="text-capitalize" style="color: var(--primary-color);">{{ $session->status }}</b></p>
                </div>
                <div class="d-flex gap-2">
                    <x-link-button href="{{ url('/session/'.$session->id) }}" variant="outline" size="sm">Open</x-link-button>
                    @if ($session->summary)<x-link-button href="{{ url('/summary/'.$session->id) }}" variant="outline" size="sm">Summary</x-link-button>@endif
                </div>
            </div>
        </x-card>
    @empty
        <x-card><p class="mb-0" style="font-weight: 700; color: var(--primary-color);">No previous sessions yet. Start your first session when you’re ready.</p></x-card>
    @endforelse
</x-app-layout>
