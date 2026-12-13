<x-focus-layout title="Admin access required" heading="Admin access" accent="required">
    <div class="in-card text-center" style="padding: 50px;">
        <x-icon name="shield-x" style="font-size: 56px; color: #b3423b;" />
        <h2 class="in-title mt-3">Admin access required</h2>
        <p class="mx-auto mt-3" style="max-width: 440px;">You are signed in, but this account is not authorized to open the admin portal.</p>
        <div class="d-flex flex-wrap justify-content-center gap-3 mt-4">
            <x-link-button href="{{ url('/dashboard') }}">Go to Dashboard</x-link-button>
            <form method="POST" action="{{ route('logout') }}">@csrf
                <x-button type="submit" variant="outline">Sign in with another account</x-button>
            </form>
        </div>
    </div>
</x-focus-layout>
