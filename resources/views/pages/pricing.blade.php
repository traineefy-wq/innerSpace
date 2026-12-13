<x-layout title="Pricing">
<x-page-header title="Pricing" accent="plan" :crumbs="[['Pricing']]" sm />
<div x-data="pricingPage(@js(['mood' => $mood]))">
    <div x-show="paymentSuccess" x-cloak class="in-overlay" role="dialog" aria-modal="true" aria-labelledby="pay-title">
        <div class="box">
            <i class="fa-solid fa-circle-check big"></i>
            <h2 id="pay-title" class="mt-3">Payment successful</h2>
            <p class="mt-2 mb-1" style="font-weight: 700;" x-text="slow ? 'Your payment was successful. Opening your session now...' : 'Preparing your session...'"></p>
            <p style="font-size: 13px;">Please do not refresh or go back.</p>
            <div x-show="redirecting" class="mt-3"><i class="fa-solid fa-spinner fa-spin" style="font-size: 30px; color: var(--accent-color);"></i></div>
            <div x-show="error" class="in-note danger mt-3 text-start" x-text="error"></div>
            <div x-show="paymentId || sessionId" class="in-soft mt-3 text-start" style="font-size: 12px;">
                <p class="mb-1" x-show="paymentId">Payment ID: <span x-text="paymentId"></span></p>
                <p class="mb-0" x-show="sessionId">Session ID: <span x-text="sessionId"></span></p>
            </div>
        </div>
    </div>

    <div class="our-pricing after-banner bg-section dark-section">
        <div class="container">
            <div class="row section-row">
                <div class="col-lg-12">
                    <div class="section-title section-title-center">
                        <h3>Pricing / Sessions</h3>
                        <h2>Choose a session that <span>works for you</span></h2>
                        <p>All sessions are private, secure and judgment-free.</p>
                        <div class="pricing-switch mt-4">
                            <button type="button" @click="billing = 'one_time'" :class="billing === 'one_time' ? 'active' : ''">One-time</button>
                            <button type="button" @click="billing = 'subscription'" :class="billing === 'subscription' ? 'active' : ''">Subscription</button>
                        </div>
                    </div>
                </div>
            </div>

            <div x-show="error && !paymentSuccess" x-cloak role="alert" class="in-note danger text-center mx-auto" style="max-width: 640px;" x-text="error"></div>
            <div x-show="notice" x-cloak class="in-note text-center mx-auto" style="max-width: 640px;" x-text="notice"></div>

            <div class="row pricing-4" x-show="billing === 'one_time'">
                @foreach ($plans as $i => $plan)
                    <div class="col-xl-3 col-md-6">
                        <div class="pricing-box {{ $plan['popular'] ? 'highlighted-box' : '' }}">
                            @if ($plan['popular'])<span class="badge-pop">Most popular</span>@endif
                            <div class="pricing-header"><h3>{{ $plan['name'] }}</h3></div>
                            <div class="pricing-content">
                                <h2>{{ $plan['price'] }} <span>One-time</span></h2>
                                <p>{{ $plan['limit_label'] }}</p>
                            </div>
                            <div class="pricing-btn">
                                <button type="button" class="btn-default" @click="select('{{ $plan['key'] }}')" :disabled="busy">
                                    <span x-show="loadingPlan === '{{ $plan['key'] }}'" x-cloak><i class="fa-solid fa-spinner fa-spin me-2"></i>Creating...</span>
                                    <span x-show="loadingPlan !== '{{ $plan['key'] }}'">Book Now</span>
                                </button>
                            </div>
                            <div class="pricing-list">
                                <ul>
                                    @foreach (['AI-powered support', 'Mood check-in', 'Session summary', 'Safety guardrails'] as $j => $line)
                                        <li>{{ $j === 3 && $i === 0 ? 'Basic support' : $line }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="row" x-show="billing === 'subscription'" x-cloak>
                @foreach ($subscriptionPlans as $plan)
                    <div class="col-lg-4 col-md-6">
                        <div class="pricing-box {{ $plan['popular'] ? 'highlighted-box' : '' }}" style="position: relative;">
                            @if ($plan['popular'])<span class="badge-pop">Recommended</span>@endif
                            <div class="pricing-header"><h3>{{ $plan['name'] }}</h3></div>
                            <div class="pricing-content">
                                <h2>{{ $plan['price'] }} <span>per month</span></h2>
                            </div>
                            <div class="pricing-btn">
                                <button type="button" class="btn-default" @click="subscribe()">Choose Plan</button>
                            </div>
                            <div class="pricing-list">
                                <ul>@foreach ($plan['features'] as $line)<li>{{ $line }}</li>@endforeach</ul>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="in-app" style="padding-top: 50px;">
        <div class="container">
            <div class="in-card d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                @if ($bypass)<p class="mb-0">Local test mode: no Razorpay keys are configured, so booking opens your session directly and no payment is taken.</p>@else<p class="mb-0">Payments are processed securely by Razorpay. Sessions unlock only after your payment is verified.</p>@endif
                <x-link-button href="{{ url('/dashboard') }}" variant="outline">Back to Dashboard</x-link-button>
            </div>
        </div>
    </div>
</div>
</x-layout>
