<x-legal-page title="Free exercises" description="Free guided breathing, grounding and thought journaling exercises. No account needed, and nothing you write is sent to us.">
    <p class="in-sub mb-4">Short, free exercises you can do right now. No account needed, and nothing you type here leaves your device.</p>
    <div class="row g-3 mb-4">
        @foreach ($exercises as $slug => $ex)
            <div class="col-md-4">
                <x-card class="h-100">
                    <x-icon :name="$ex['icon']" class="in-icon-lg" />
                    <h3 class="mt-3 mb-2">{{ $ex['title'] }}</h3>
                    <p>{{ $ex['blurb'] }}</p>
                    <p style="font-size: 13px;">About {{ $ex['minutes'] }} {{ \Illuminate\Support\Str::plural('minute', $ex['minutes']) }}</p>
                    <x-link-button href="{{ route('exercise', $slug) }}" variant="outline" size="sm">Start</x-link-button>
                </x-card>
            </div>
        @endforeach
    </div>
    <div class="in-note warn"><x-icon name="alert-triangle" /> These exercises are for everyday stress and are not treatment. If you feel unsafe, call 112 in India. <a href="{{ route('helplines') }}">See help lines</a>.</div>
</x-legal-page>
