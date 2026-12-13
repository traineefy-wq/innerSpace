@php
$user = auth()->user();
$links = $user
    ? [['Home', '/', 'home'], ['Dashboard', '/dashboard', 'dashboard'], ['New Session', '/mood', 'mood'], ['Exercises', '/exercises', 'exercises'], ['Pricing', '/pricing', 'pricing'], ['Safety', '/safety', 'safety']]
    : [['Home', '/', 'home'], ['How it works', '/#how', null], ['Topics', '/topics', 'topics'], ['Exercises', '/exercises', 'exercises'], ['Pricing', '/#pricing', null], ['Safety', '/safety', 'safety'], ['Help', '/help', 'help']];
$current = match (true) {
    request()->is('/') => 'home',
    request()->is('dashboard') => 'dashboard',
    request()->is('mood') => 'mood',
    request()->is('topics', 'topics/*') => 'topics',
    request()->is('exercises', 'exercises/*') => 'exercises',
    request()->is('pricing') => 'pricing',
    request()->is('safety', 'helplines') => 'safety',
    request()->is('help') => 'help',
    default => null,
};
@endphp
<header class="main-header bg-section">
    <div class="header-sticky">
        <nav class="navbar navbar-expand-lg">
            <div class="container-fluid">
                <a class="navbar-brand" href="{{ url('/') }}" aria-label="InnerSpace Global home"><x-brand-mark /></a>

                <div class="collapse navbar-collapse main-menu">
                    <div class="nav-menu-wrapper">
                        <ul class="navbar-nav mr-auto" id="menu">
                            @foreach ($links as [$label, $href, $key])
                                <li class="nav-item"><a class="nav-link {{ $key && $key === $current ? 'is-current' : '' }}" href="{{ url($href) }}" @if ($key && $key === $current) aria-current="page" @endif>{{ $label }}</a></li>
                            @endforeach
                            @if ($user?->isAdmin())
                                <li class="nav-item"><a class="nav-link" href="{{ url('/admin') }}">Admin</a></li>
                            @endif
                            @guest
                                <li class="nav-item"><a class="nav-link" href="{{ url('/auth?mode=login') }}">Login</a></li>
                                <li class="nav-item highlighted-menu"><a class="nav-link" href="{{ url('/auth') }}">Start your journey</a></li>
                            @endguest
                        </ul>
                    </div>

                    <div class="header-btn">
                        @auth
                            <a href="{{ url('/dashboard') }}" class="btn-default btn-highlighted">Dashboard</a>
                        @else
                            <a href="{{ url('/auth') }}" class="btn-default btn-highlighted">Start your journey</a>
                        @endauth
                    </div>
                </div>
                <div class="navbar-toggle"></div>
            </div>
        </nav>
        <div class="responsive-menu"></div>
    </div>
</header>
