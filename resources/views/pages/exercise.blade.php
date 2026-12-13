<x-legal-page :title="$exercise['title']" :description="$exercise['blurb'].' Free, private, no account needed.'">
    <p class="in-sub mb-4">{{ $exercise['intro'] }}</p>

    @if ($exercise['kind'] === 'breathing')
        <x-card class="text-center" x-data="breathingExercise({{ \Illuminate\Support\Js::from($exercise['phases']) }}, {{ (int) $exercise['rounds'] }})">
            <div class="breath-stage" role="img" aria-label="Breathing guide circle">
                <div class="breath-circle" :style="circleStyle()"></div>
            </div>
            <p class="mt-3 mb-1" style="font-size: 26px; font-weight: 700; color: var(--primary-color);" aria-live="polite" x-text="label"></p>
            <p class="mb-3" x-show="running" x-cloak x-text="'Round ' + round + ' of ' + rounds"></p>
            <p class="mb-3" x-show="done" x-cloak>{{ $exercise['after'] }}</p>
            <button type="button" class="btn-default btn-highlighted" x-show="!running" @click="start()" x-text="done ? 'Do it again' : 'Begin'"></button>
            <button type="button" class="btn-default" x-show="running" x-cloak @click="stop()">Stop</button>
        </x-card>

    @elseif ($exercise['kind'] === 'grounding')
        <x-card x-data="groundingExercise({{ \Illuminate\Support\Js::from($exercise['steps']) }})">
            <template x-if="!done">
                <div class="text-center">
                    <p class="mb-1" style="font-size: 13px;" x-text="'Step ' + (i + 1) + ' of ' + steps.length"></p>
                    <p style="font-size: 64px; font-weight: 700; color: var(--accent-color); line-height: 1;" x-text="steps[i].count"></p>
                    <p class="my-3" style="font-size: 20px; color: var(--primary-color); font-weight: 600;" aria-live="polite" x-text="steps[i].prompt"></p>
                    <div class="d-flex justify-content-center gap-2">
                        <button type="button" class="btn-default" :disabled="i === 0" @click="i--">Back</button>
                        <button type="button" class="btn-default btn-highlighted" @click="next()" x-text="i === steps.length - 1 ? 'Finish' : 'Next'"></button>
                    </div>
                </div>
            </template>
            <div x-show="done" x-cloak class="text-center">
                <p style="font-size: 20px; color: var(--primary-color); font-weight: 600;">{{ $exercise['after'] }}</p>
                <button type="button" class="btn-default" @click="restart()">Start again</button>
            </div>
        </x-card>

    @else
        <x-card x-data="thoughtJournal()">
            <form @submit.prevent="finish()">
                @foreach ($exercise['fields'] as $field)
                    <div class="mb-3">
                        <label class="form-label" for="f-{{ $field['key'] }}" style="font-weight: 700; color: var(--primary-color);">{{ $field['label'] }}</label>
                        <p class="mb-1" style="font-size: 13px;">{{ $field['hint'] }}</p>
                        <textarea id="f-{{ $field['key'] }}" class="form-control" rows="2" maxlength="500" x-model="values.{{ $field['key'] }}"></textarea>
                    </div>
                @endforeach
                <div class="d-flex gap-2">
                    <button type="submit" class="btn-default btn-highlighted">Done</button>
                    <button type="button" class="btn-default" @click="clear()">Clear</button>
                </div>
            </form>
            <div x-show="done" x-cloak class="in-note mt-4 mb-0" role="status">
                <b>Your kinder thought:</b> <span x-text="values.kinder || 'Write one above, even a short one.'"></span><br>
                {{ $exercise['after'] }} Your words stay on this device only.
            </div>
        </x-card>
    @endif

    <x-card class="text-center">
        <h3 class="mb-2">Want to talk it through?</h3>
        <p class="mb-3">Start a private session with a short mood check-in.</p>
        <x-link-button href="{{ url('/mood') }}">Start a check-in</x-link-button>
    </x-card>

    <h3 class="mb-3">More exercises</h3>
    <div class="row g-3 mb-3">
        @foreach ($others as $otherSlug => $other)
            <div class="col-md-6"><x-card class="h-100"><h4 class="mb-2" style="font-size: 18px;">{{ $other['title'] }}</h4><a href="{{ route('exercise', $otherSlug) }}">Start</a></x-card></div>
        @endforeach
    </div>
    <div class="in-note warn"><x-icon name="alert-triangle" /> Not treatment or emergency support. If you feel unsafe, call 112 in India. <a href="{{ route('helplines') }}">See help lines</a>.</div>

    @push('scripts')
        <script src="{{ asset('js/exercises.js') }}"></script>
    @endpush
</x-legal-page>
