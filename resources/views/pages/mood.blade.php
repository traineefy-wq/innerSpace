@php $moodCards = [['😣', 'Awful'], ['🙁', 'Not good'], ['😐', 'Okay'], ['😊', 'Good'], ['🙂', 'Great']]; @endphp
<x-focus-layout title="Mood check-in" heading="Mood check-in" wide>
<div x-data="moodPage()" class="row">
    <div class="col-lg-7">
        <h2 class="in-title">Mood Check-in</h2>
        <p class="in-sub mb-4">Help us understand how you’re feeling right now.</p>
        @if ($topic)
            <div class="in-note"><x-icon name="leaf" /> You are here about <b>{{ $topic }}</b>. You can mention it in your session.</div>
        @endif

        <x-card>
            <h2 class="mb-4">How would you rate your mood?</h2>
            <div class="row g-3">
                @foreach ($moodCards as [$emoji, $label])
                    <div class="col-6 col-sm">
                        <button type="button" class="pick-card" @click="pick('{{ $label }}')" :aria-pressed="mood === '{{ $label }}'" :class="mood === '{{ $label }}' ? 'active' : ''">
                            <span class="emoji">{{ $emoji }}</span><span class="name">{{ $label }}</span>
                        </button>
                    </div>
                @endforeach
            </div>
        </x-card>

        <x-card>
            <div class="d-flex align-items-center justify-content-between"><h2 class="mb-0">Mood intensity</h2><span class="score-badge" x-text="score"></span></div>
            <p class="mt-2 mb-4">On a scale of 1 to 10</p>
            <input class="form-range" type="range" min="1" max="10" x-model.number="score" aria-label="Mood intensity from 1 to 10">
            <div class="d-flex justify-content-between" style="font-size: 12px;"><span>1</span><span>10</span></div>
        </x-card>

        <x-card>
            <h2 class="mb-1">What best describes how you feel?</h2>
            <p class="mb-3" style="font-size: 14px;">Select all that apply</p>
            <div class="d-flex flex-wrap gap-2">
                @foreach ($emotions as $e)
                    <button type="button" class="chip" @click="toggle('{{ $e }}')" :aria-pressed="emotions.includes('{{ $e }}')" :class="emotions.includes('{{ $e }}') ? 'active' : ''">{{ $e }}</button>
                @endforeach
            </div>
        </x-card>

        <x-card>
            <h2 class="mb-1">Are you safe right now?</h2>
            <p class="mb-3" style="font-size: 14px;">If you are not safe, we will point you to people who can help immediately.</p>
            <div class="d-flex gap-2" role="group" aria-label="Are you safe right now?">
                <button type="button" class="chip" @click="safe = true" :aria-pressed="safe" :class="safe ? 'active' : ''">Yes, I am safe</button>
                <button type="button" class="chip danger" @click="safe = false" :aria-pressed="!safe" :class="!safe ? 'active' : ''">No</button>
            </div>
        </x-card>
    </div>

    <div class="col-lg-5">
        <x-card class="in-form">
            <h2 class="mb-1">Anything on your mind?</h2>
            <p class="mb-3" style="font-size: 14px;">Optional</p>
            <x-textarea rows="7" placeholder="Write your thoughts..." x-model="note" maxlength="500" />
            <p class="mt-2 mb-0 text-end" style="font-size: 12px;"><span x-text="note.length"></span>/500</p>
        </x-card>

        <x-card class="dark text-center">
            <div style="font-size: 40px;" aria-hidden="true">🌿</div>
            <h2 class="mt-3">You’ve taken a great step</h2>
            <p class="mb-4">towards understanding yourself better.</p>
            <button type="button" class="btn-default btn-highlighted btn-block-in" @click="submit()" :disabled="loading">
                <i class="fa-solid fa-spinner fa-spin me-2" x-show="loading" x-cloak></i>
                <span x-text="loading ? 'Saving...' : 'Continue to Session'"></span>
            </button>
        </x-card>

        <div x-show="error" x-cloak role="alert" class="in-note danger" x-text="error"></div>

        <div class="in-note warn"><x-icon name="alert-triangle" /> This app is not emergency support. If you are unsafe, contact local emergency services immediately.</div>
    </div>
</div>
</x-focus-layout>
