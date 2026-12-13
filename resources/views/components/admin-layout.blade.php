@props(['title' => 'Admin', 'active' => '/admin'])
@php
$user = auth()->user();
$groups = \App\Support\AdminNav::items($user);
$roleName = $user->isAllowListed() ? 'Super Admin' : ($user->role?->name ?? 'Staff');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <base target="_self">
    <title>{{ $title }} · Admin · InnerSpace Global</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com/">
    <link rel="preconnect" href="https://fonts.gstatic.com/" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lora:ital,wght@0,400..700;1,400..700&amp;family=Plus+Jakarta+Sans:ital,wght@0,200..800;1,200..800&amp;display=swap" rel="stylesheet">
    <link href="{{ asset('template/css/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('template/css/all.min.css') }}" rel="stylesheet">
    <link href="{{ asset('css/innerspace.css') }}" rel="stylesheet">
    <link href="{{ asset('css/admin.css') }}" rel="stylesheet">
    @stack('head')
</head>
<body class="adm-body">
<div class="adm" x-data="{ open: false }" @keydown.escape.window="open = false">
    <div class="adm-backdrop" x-show="open" x-cloak @click="open = false"></div>
    <aside class="adm-side" :class="{ 'is-open': open }" aria-label="Admin navigation">
        <a href="{{ url('/admin') }}" class="adm-brand"><x-brand-mark compact /> <span>Admin</span></a>
        <nav>
            @foreach ($groups as $group => $items)
                <p class="adm-group">{{ $group }}</p>
                @foreach ($items as $item)
                    <a href="{{ url($item['path']) }}" @if ($active === $item['path']) aria-current="page" @endif><x-icon :name="$item['icon']" /> {{ $item['label'] }}</a>
                @endforeach
            @endforeach
        </nav>
        <div class="adm-user">
            <p class="adm-user-name">{{ $user->name ?: $user->email }}</p>
            <p class="adm-user-role">{{ $roleName }}</p>
            <a href="{{ url('/dashboard') }}" class="adm-link">Back to app</a>
            <form method="POST" action="{{ route('logout') }}">@csrf
                <button type="submit" class="adm-logout"><x-icon name="log-out" /> Logout</button>
            </form>
        </div>
    </aside>
    <div class="adm-main">
        <header class="adm-top">
            <button type="button" class="adm-menu" @click="open = true" aria-label="Open menu"><x-icon name="menu" /></button>
            <h1 class="adm-title">{{ $title }}</h1>
        </header>
        <main class="adm-content">
            @if (session('status'))
                <div class="in-note" role="status">{{ session('status') }}</div>
            @endif
            @if ($errors->any())
                <div class="in-note danger" role="alert">{{ $errors->first() }}</div>
            @endif
            {{ $slot }}
        </main>
    </div>
</div>
@vite('resources/js/app.js')
@stack('scripts')
</body>
</html>
