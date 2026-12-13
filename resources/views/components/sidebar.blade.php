@props(['active' => ''])
@php
$nav = [
    ['Dashboard', '/dashboard', 'home'],
    ['New Session', '/mood', 'plus'],
    ['Mood Check-in', '/mood', 'smile'],
    ['History', '/history', 'history'],
    ['Insights', '/insights', 'bar-chart'],
    ['Journal', '/journal', 'book-open'],
    ['Exercises', '/exercises', 'leaf'],
    ['Settings', '/settings', 'settings'],
    ['Help & Support', '/help', 'circle-help'],
];
@endphp
<aside class="in-side">
    <nav aria-label="App">
        @foreach ($nav as [$label, $href, $icon])
            <a href="{{ url($href) }}" @if ($active === $label) aria-current="page" @endif><x-icon :name="$icon" /> {{ $label }}</a>
        @endforeach
    </nav>
    <div class="side-premium">
        <x-icon name="crown" />
        <h4>Go Premium</h4>
        <p>Unlock unlimited sessions, AI insights &amp; more.</p>
        <x-link-button href="{{ url('/pricing') }}" variant="light" size="sm">Upgrade Now</x-link-button>
    </div>
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="side-logout"><x-icon name="log-out" /> Logout</button>
    </form>
</aside>
