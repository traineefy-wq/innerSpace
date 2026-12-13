@php
$titles = ['signup' => 'Welcome to your calm space', 'forgot' => 'Reset your password', 'login' => 'Welcome back'];
$subs = [
    'signup' => 'Create your account, then start with a first mood check-in.',
    'forgot' => 'We will send a secure password reset link to your email.',
    'login' => 'Continue your calm reflection journey.',
];
$crumb = ['signup' => 'Create account', 'forgot' => 'Reset password', 'login' => 'Login'][$mode];
$action = ['signup' => route('register'), 'forgot' => route('password.email'), 'login' => route('login.store')][$mode];
$submit = ['signup' => 'Create account', 'forgot' => 'Send reset link', 'login' => 'Login'][$mode];
@endphp
<x-layout :title="$titles[$mode]">
    <x-page-header :title="$crumb" :crumbs="[[$crumb]]" sm />
    <div class="in-app">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-7">
                    <div class="in-card in-form" style="padding: 44px;">
                        <h2 class="in-title">{{ $titles[$mode] }}</h2>
                        <p class="in-sub">{{ $subs[$mode] }}</p>

                        <form method="POST" action="{{ $action }}" class="mt-4" novalidate>
                            @csrf
                            @if ($mode === 'login')<input type="hidden" name="next" value="{{ $next }}">@endif

                            @if ($mode === 'signup')
                                <div class="mb-3">
                                    <label class="lbl" for="full_name"><x-icon name="user-round" /> Full name</label>
                                    <x-input id="full_name" name="full_name" value="{{ old('full_name') }}" placeholder="Aarav Mehta" autocomplete="name" required />
                                </div>
                            @endif

                            <div class="mb-3">
                                <label class="lbl" for="email"><x-icon name="mail" /> Email address</label>
                                <x-input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="you@example.com" autocomplete="email" required />
                            </div>

                            @if ($mode !== 'forgot')
                                <div class="mb-3">
                                    <label class="lbl" for="password"><x-icon name="lock" /> Password</label>
                                    <div class="pw-wrap">
                                        <x-input id="password" type="password" name="password" placeholder="••••••••" autocomplete="{{ $mode === 'signup' ? 'new-password' : 'current-password' }}" required />
                                        <button type="button" data-toggle-password="#password" aria-label="Show password"><i class="fa-regular fa-eye"></i></button>
                                    </div>
                                </div>
                            @endif

                            @if ($mode === 'signup')
                                <div class="mb-3">
                                    <label class="lbl" for="password_confirmation"><x-icon name="lock" /> Confirm password</label>
                                    <x-input id="password_confirmation" type="password" name="password_confirmation" placeholder="••••••••" autocomplete="new-password" required />
                                </div>

                                <div class="in-note warn">
                                    <strong style="color: inherit;">Not for emergencies</strong><br>
                                    For serious or recurring concerns, consult a qualified professional. If you are in immediate danger, call 112 in India and contact a trusted person nearby.
                                    <div class="mt-2" style="font-size: 13px;">
                                        <a class="in-link" href="{{ url('/safety') }}" target="_blank" rel="noopener">Safety</a> ·
                                        <a class="in-link" href="{{ url('/privacy') }}" target="_blank" rel="noopener">Privacy</a> ·
                                        <a class="in-link" href="{{ url('/terms') }}" target="_blank" rel="noopener">Terms</a> ·
                                        <a class="in-link" href="{{ url('/disclaimer') }}" target="_blank" rel="noopener">Disclaimer</a> ·
                                        <a class="in-link" href="{{ url('/refund') }}" target="_blank" rel="noopener">Refund</a>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    @foreach ($consents as $name => $text)
                                        <label class="form-check" for="{{ $name }}">
                                            <input class="form-check-input" type="checkbox" id="{{ $name }}" name="{{ $name }}" value="1" @checked(old($name))>
                                            <span>{{ $text }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            @endif

                            @if ($mode === 'login')
                                <label class="form-check" for="remember">
                                    <input class="form-check-input" type="checkbox" id="remember" name="remember" value="1">
                                    <span>Keep me signed in</span>
                                </label>
                            @endif

                            <x-button type="submit" block>{{ $submit }}</x-button>

                            <div class="text-center mt-4" style="font-size: 14px;">
                                @if ($mode === 'login')<p class="mb-2"><a class="in-link" href="{{ url('/auth?mode=forgot') }}">Forgot password?</a></p>@endif
                                <p class="mb-0">
                                    @if ($mode === 'signup') Already have an account? <a class="in-link" href="{{ url('/auth?mode=login') }}">Log in</a>
                                    @elseif ($mode === 'forgot') Remembered password? <a class="in-link" href="{{ url('/auth?mode=login') }}">Back to login</a>
                                    @else New here? <a class="in-link" href="{{ url('/auth?mode=signup') }}">Create account</a>
                                    @endif
                                </p>
                            </div>

                            @if ($errors->any())
                                <p class="in-alert err" role="alert">{{ $errors->first() }}</p>
                            @endif
                            @if (session('status'))
                                <p class="in-alert ok" role="status">{{ session('status') }}</p>
                            @endif
                        </form>
                    </div>
                </div>

                <div class="col-lg-5 d-none d-lg-block">
                    <div class="auth-panel calm">
                        <div>
                            <x-brand-mark class="mb-3" />
                            <h3>Take a breath. You are in the right place.</h3>
                            <ul>
                                <li>Personalised support</li>
                                <li>Private &amp; confidential</li>
                                <li>Available 24/7</li>
                                <li>Safety boundaries built in</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-layout>
