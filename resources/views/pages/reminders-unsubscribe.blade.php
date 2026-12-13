<x-legal-page title="Check-in reminders">
    @if ($done)
        <x-card class="text-center">
            <x-icon name="check-circle" class="in-icon-lg" />
            <h2 class="mt-3 mb-2">Reminders are off</h2>
            <p class="mb-3">We will not email you check-in reminders any more. You can turn them back on any time in Settings.</p>
            <x-link-button href="{{ url('/settings') }}" variant="outline">Go to Settings</x-link-button>
        </x-card>
    @else
        <x-card class="text-center">
            <x-icon name="mail" class="in-icon-lg" />
            <h2 class="mt-3 mb-2">Turn off check-in reminders?</h2>
            <p class="mb-3">You will stop getting the daily check-in email. Your account and sessions are not affected.</p>
            <form method="POST" action="{{ request()->fullUrl() }}">@csrf
                <x-button type="submit">Turn off reminders</x-button>
            </form>
        </x-card>
    @endif
</x-legal-page>
