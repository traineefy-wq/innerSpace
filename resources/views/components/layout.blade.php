@props(['title' => null, 'description' => null])
@php
$metaTitle = ($title ? $title.' · ' : '').'InnerSpace Global';
$metaDescription = $description ?? 'Your private AI mental wellness companion.';
// Signed-in pages and account/email-link pages must never appear in search results.
$noindex = auth()->check() || request()->is('auth', 'auth/*', 'reminders/*');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="{{ $metaDescription }}">
    <title>{{ $metaTitle }}</title>
    <link rel="canonical" href="{{ url()->current() }}">
    @if ($noindex)
        <meta name="robots" content="noindex, nofollow">
    @endif
    <meta property="og:site_name" content="InnerSpace Global">
    <meta property="og:type" content="website">
    <meta property="og:title" content="{{ $metaTitle }}">
    <meta property="og:description" content="{{ $metaDescription }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="{{ asset('template/images/hero-image.png') }}">
    <meta name="twitter:card" content="summary_large_image">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com/">
    <link rel="preconnect" href="https://fonts.gstatic.com/" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lora:ital,wght@0,400..700;1,400..700&amp;family=Plus+Jakarta+Sans:ital,wght@0,200..800;1,200..800&amp;display=swap" rel="stylesheet">
    <link href="{{ asset('template/css/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('template/css/slicknav.min.css') }}" rel="stylesheet">
    <link href="{{ asset('template/css/all.min.css') }}" rel="stylesheet">
    <link href="{{ asset('template/css/animate.css') }}" rel="stylesheet">
    <link href="{{ asset('template/css/custom.css') }}" rel="stylesheet">
    <link href="{{ asset('css/innerspace.css') }}" rel="stylesheet">
    @stack('head')
</head>
<body>
    <div class="preloader">
        <div class="loading-container">
            <div class="loading"></div>
            <div id="loading-icon"><img src="{{ asset('template/images/loader.svg') }}" alt=""></div>
        </div>
    </div>

    <x-announcement />

    <x-site-header />

    {{ $slot }}

    <x-site-footer />

    <script src="{{ asset('template/js/jquery.min.js') }}"></script>
    <script src="{{ asset('template/js/bootstrap.min.js') }}"></script>
    <script src="{{ asset('template/js/jquery.slicknav.js') }}"></script>
    <script src="{{ asset('template/js/gsap.min.js') }}"></script>
    <script src="{{ asset('template/js/ScrollTrigger.min.js') }}"></script>
    <script src="{{ asset('template/js/SplitText.min.js') }}"></script>
    <script src="{{ asset('template/js/wow.min.js') }}"></script>
    <script src="{{ asset('js/site.js') }}"></script>
    @vite('resources/js/app.js')
    @stack('scripts')
</body>
</html>
