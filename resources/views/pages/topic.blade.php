<x-legal-page :title="$topic['title']" :description="$topic['headline'].'. '.$topic['description'].' Reflect privately with InnerSpace Global.'">
    <h2 class="in-title">{{ $topic['headline'] }}</h2>
    <p class="in-sub mb-4">{{ $topic['intro'] }}</p>

    <div class="row g-3">
        <div class="col-md-6">
            <x-card class="h-100">
                <h3 class="mb-3">You might notice</h3>
                <ul class="mb-0">@foreach ($topic['signs'] as $item)<li class="mb-2">{{ $item }}</li>@endforeach</ul>
            </x-card>
        </div>
        <div class="col-md-6">
            <x-card class="h-100">
                <h3 class="mb-3">Small steps to try</h3>
                <ol class="mb-0">@foreach ($topic['try'] as $item)<li class="mb-2">{{ $item }}</li>@endforeach</ol>
            </x-card>
        </div>
    </div>

    <x-card>
        <h3 class="mb-2">A question to sit with</h3>
        <p class="in-note mb-0" style="font-weight: 700;">{{ $topic['reflect'] }}</p>
    </x-card>

    <x-card class="dark text-center">
        <h2 class="mb-2">Talk it through, privately</h2>
        <p class="mb-4">Start with a short mood check-in, then reflect with a calm AI companion and leave with one small next step.</p>
        <x-link-button href="{{ url('/mood?topic='.$topic['slug']) }}" variant="light">Start a check-in</x-link-button>
        <a href="{{ route('exercises') }}" class="d-block mt-3">Or try a free exercise first</a>
    </x-card>

    @if ($topic['care_note'])
        <div class="in-note warn"><x-icon name="alert-triangle" /> {{ $topic['care_note'] }} <a href="{{ route('helplines') }}">See help lines</a>.</div>
    @endif
    <div class="in-note"><x-icon name="shield-check" /> InnerSpace Global is an AI wellness companion for reflection and stress support. It is not therapy, medical advice or emergency support. For serious or ongoing concerns, please speak to a qualified professional. In immediate danger, call 112.</div>

    <h3 class="mb-3">Other topics</h3>
    <div class="row g-3">
        @foreach ($related as $slug => $other)
            <div class="col-md-4"><x-card class="h-100"><h4 class="mb-2" style="font-size: 18px;">{{ $other['title'] }}</h4><a href="{{ route('topic', $slug) }}">Read more</a></x-card></div>
        @endforeach
    </div>
</x-legal-page>
