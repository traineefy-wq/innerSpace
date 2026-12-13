<x-app-layout active="Settings" heading="Settings">
    <h2 class="in-title">Settings</h2>
    <p class="in-sub mb-4">Manage your account and privacy preferences.</p>
    <div class="row">
        <div class="col-lg-6">
            <x-card class="h-100">
                <x-icon name="user-round" class="in-icon-lg" />
                <h2 class="mt-3 mb-3">Profile</h2>
                <p class="mb-2"><b style="color: var(--primary-color);">Name:</b> {{ $user->name ?: explode('@', $user->email)[0] }}</p>
                <p class="mb-2"><b style="color: var(--primary-color);">Email:</b> {{ $user->email }}</p>
                <p class="mb-0"><b style="color: var(--primary-color);">Plan:</b> Free Plan</p>
            </x-card>
        </div>
        <div class="col-lg-6">
            <x-card class="h-100">
                <x-icon name="shield-check" class="in-icon-lg" />
                <h2 class="mt-3 mb-3">Privacy &amp; safety</h2>
                <p>InnerSpace Global stores only required wellness session data. It is not emergency support, diagnosis, therapy, or medical treatment.</p>
                <x-link-button href="{{ url('/safety') }}" variant="outline">View Safety Page</x-link-button>
            </x-card>
        </div>
    </div>

    <div x-data="preferences(@js($prefs))">
        <x-card>
            <x-icon name="sparkles" class="in-icon-lg" />
            <h2 class="mt-3 mb-2">How the AI talks to you</h2>
            <p class="mb-3">Pick the style that feels right. Every style keeps the same safety boundaries. You can change it any time and it applies from your next message.</p>
            <div class="row g-3">
                @foreach ($tones as $key => $tone)
                    <div class="col-md-4">
                        <button type="button" class="pick-card w-100 text-start" :class="tone === '{{ $key }}' ? 'active' : ''" :aria-pressed="tone === '{{ $key }}'" :disabled="busy" @click="setTone('{{ $key }}')">
                            <span class="name">{{ $tone['label'] }}</span>
                            <span class="d-block mt-1" style="font-size: 13px; font-weight: 400;">{{ $tone['description'] }}</span>
                        </button>
                    </div>
                @endforeach
            </div>
        </x-card>

        <x-card>
            <x-icon name="brain" class="in-icon-lg" />
            <h2 class="mt-3 mb-2">Remember my earlier sessions</h2>
            <p class="mb-3">When this is on, short summaries of your recent completed sessions are shared with the AI so it can follow up on what you talked about before. Your raw messages are not reused. Turn it off any time and the AI will start fresh each session.</p>
            <button type="button" class="chip" :class="memory ? 'active' : ''" :aria-pressed="memory" :disabled="busy" @click="toggleMemory()">
                <span x-text="memory ? 'Memory is on' : 'Memory is off'"></span>
            </button>
        </x-card>

        <x-card>
            <x-icon name="mail" class="in-icon-lg" />
            <h2 class="mt-3 mb-2">Daily check-in reminder</h2>
            <p class="mb-3">An optional email, once a day at the time you choose, that links to a one-minute check-in. It is off unless you turn it on, it skips days you have already checked in, and every email has a link to switch it off. The email says nothing about your mood or sessions.</p>
            <div class="d-flex flex-wrap align-items-center gap-3">
                <button type="button" class="chip" :class="remind ? 'active' : ''" :aria-pressed="remind" :disabled="busy" @click="toggleReminders()">
                    <span x-text="remind ? 'Reminders are on' : 'Reminders are off'"></span>
                </button>
                <label class="d-flex align-items-center gap-2 mb-0" x-show="remind" x-cloak>
                    <span>Send at</span>
                    <select class="form-select" style="width: auto;" :disabled="busy" :value="hour" @change="setHour($event.target.value)" aria-label="Reminder time (India Standard Time)">
                        @foreach ($hours as $h => $label)
                            <option value="{{ $h }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    <span style="font-size: 13px;">IST</span>
                </label>
            </div>
            <p class="mt-3 mb-0" style="font-size: 13px;">Emails go to {{ $user->email }}.</p>
        </x-card>

        <p class="in-note mb-3" x-show="saved" x-cloak role="status" x-text="saved"></p>
        <p class="in-note danger mb-3" x-show="error" x-cloak role="alert" x-text="error"></p>
    </div>

    <x-card>
        <h2 class="mb-4">Account actions</h2>
        <div class="d-flex flex-wrap gap-3">
            <x-link-button href="{{ url('/auth/update-password') }}" variant="outline">Change Password</x-link-button>
            <form method="POST" action="{{ route('logout') }}">@csrf
                <x-button type="submit" variant="danger">Logout</x-button>
            </form>
        </div>
    </x-card>

    @push('scripts')
        <script src="{{ asset('js/settings.js') }}"></script>
    @endpush
</x-app-layout>
