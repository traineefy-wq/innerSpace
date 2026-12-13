<x-legal-page title="Topics" accent="you can bring" description="Everyday pressures like work stress, overthinking, sleep worry and relationship strain, with small reflective steps you can try today.">
    <p class="in-sub mb-4">Pick what feels closest. Each page has a few gentle ideas, one question to reflect on, and a way to talk it through privately.</p>
    <div class="row g-3 mb-4">
        @foreach ($topics as $slug => $topic)
            <div class="col-md-6">
                <x-card class="h-100">
                    <h3 class="mb-2">{{ $topic['title'] }}</h3>
                    <p>{{ $topic['description'] }}</p>
                    <x-link-button href="{{ route('topic', $slug) }}" variant="outline" size="sm">Read more</x-link-button>
                </x-card>
            </div>
        @endforeach
    </div>
    <div class="in-note warn"><x-icon name="alert-triangle" /> InnerSpace Global is not therapy, diagnosis or emergency support. If you are in immediate danger, call 112 in India. <a href="{{ route('helplines') }}">See help lines</a>.</div>
</x-legal-page>
