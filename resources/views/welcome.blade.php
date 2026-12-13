@php
$img = fn (string $file) => asset('template/images/'.$file);
$site = app(\App\Services\SiteMedia::class);

$about = [
    ['about_1', 'Private & Secure', 'Your conversations are designed to stay private and confidential.', 'about-box-1', ''],
    ['about_2', 'AI-Powered Support', 'A compassionate AI that listens, reflects, and guides gently.', 'about-box-2', '0.2s'],
    ['about_3', 'Available 24/7', 'A calm space whenever your mind needs a pause.', 'about-box-3', '0.4s'],
];
$steps = [
    ['Mood check-in', 'Start with how you feel, how strong it is, and one honest note.'],
    ['Choose a session', 'Pick quick text, deep text, or voice-style support.'],
    ['Talk privately', 'Reflect with a warm AI companion that keeps replies concise.'],
    ['Leave with clarity', 'Get a summary, a gentle reframe, and a small action plan.'],
];
$faqs = [
    ['Is this therapy?', 'No. InnerSpace Global is an AI mental wellness companion for reflection, journaling and stress support. It does not provide diagnosis, treatment, medical advice or emergency support.'],
    ['Is my conversation private?', 'Session data is stored for your history and for safety monitoring. Please avoid sharing anything you do not want processed for the service. See the <a href="'.url('/privacy').'">Privacy Policy</a>.'],
    ['Can I use voice?', 'Yes, with a voice session. Your browser asks for microphone permission, your voice note is transcribed, and only the text is used. The audio itself is not stored.'],
    ['What if I am in danger?', 'Please contact emergency services right away. In India, call 112 and reach out to a trusted person nearby. The app pauses normal AI replies when it detects crisis language.'],
];
@endphp
<x-layout>
    {{-- Hero: video background when a video is configured (public/videos/hero-bg.mp4 or HERO_VIDEO_URL), else the image hero --}}
    <div class="hero {{ $heroVideo ? 'hero-bg-image hero-video' : '' }} bg-section dark-section" @if ($heroVideo && $site->hasOverride('hero_poster')) style="background-image: url('{{ $site->imageUrl('hero_poster') }}'); background-size: cover; background-position: center;" @endif>
        @if ($heroVideo)
            <div class="hero-bg-video" aria-hidden="true">
                <video id="myvideo" autoplay muted loop playsinline preload="metadata" poster="{{ $site->imageUrl('hero_poster') }}" tabindex="-1">
                    <source src="{{ $heroVideo }}" type="{{ $heroVideoMime ?? 'video/mp4' }}">
                </video>
            </div>
        @endif
        <div class="hero-section">
            <div class="container-fluid">
                <div class="row">
                    <div class="col-lg-6">
                        <div class="hero-content">
                            <div class="section-title">
                                <h3 class="wow fadeInUp">Your AI mental wellness companion</h3>
                                <h1 class="text-anime-style-2">A calm space for <span>your mind &amp; heart</span></h1>
                                <p class="wow fadeInUp" data-wow-delay="0.2s">InnerSpace Global is your AI-powered mental wellness companion. Talk, reflect, feel lighter, and take one small next step.</p>
                            </div>
                            <div class="hero-btn wow fadeInUp" data-wow-delay="0.4s">
                                <a href="{{ url('/auth') }}" class="btn-default btn-highlighted">Start your journey</a>
                                <a href="#how" class="btn-default border-btn">How it works</a>
                            </div>
                            @if ($heroVideo)
                                <p class="hero-video-note"><i class="fa-solid fa-shield-halved"></i> Private &amp; confidential. Safety boundaries are built in. Not for emergencies: call 112 in India.</p>
                            @endif
                        </div>
                    </div>
                    @unless ($heroVideo)
                        <div class="col-lg-6">
                            <div class="hero-img">
                                <figure><img src="{{ $site->imageUrl('hero_image') }}" alt="{{ $site->imageAlt('hero_image') }}"></figure>
                                <div class="hero-safe-box">
                                    <strong><i class="fa-solid fa-shield-halved"></i>Private &amp; confidential</strong>
                                    <span>Safety boundaries are built in. Not for emergencies: call 112 in India.</span>
                                </div>
                            </div>
                        </div>
                    @endunless
                </div>
            </div>
        </div>
        @if ($heroVideo)
            <button type="button" class="hero-video-toggle" id="heroVideoToggle" aria-pressed="false" aria-label="Pause background video"><i class="fa-solid fa-pause" aria-hidden="true"></i></button>
        @endif
    </div>
    @if ($heroVideo)
        @push('scripts')
            <script>
                (function () {
                    var video = document.getElementById('myvideo');
                    var btn = document.getElementById('heroVideoToggle');
                    if (!video || !btn) return;
                    var icon = btn.querySelector('i');
                    function sync() {
                        var paused = video.paused;
                        btn.setAttribute('aria-pressed', paused ? 'true' : 'false');
                        btn.setAttribute('aria-label', paused ? 'Play background video' : 'Pause background video');
                        icon.className = paused ? 'fa-solid fa-play' : 'fa-solid fa-pause';
                    }
                    // Respect "reduce motion": show the still poster instead of autoplaying.
                    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) video.pause();
                    btn.addEventListener('click', function () { video.paused ? video.play() : video.pause(); });
                    video.addEventListener('play', sync);
                    video.addEventListener('pause', sync);
                    // If the file cannot load, fall back to the poster and hide the control.
                    video.addEventListener('error', function () { btn.hidden = true; }, true);
                    sync();
                })();
            </script>
        @endpush
    @endif

    {{-- About / pillars --}}
    <div class="about-us" id="features">
        <div class="container">
            <div class="row section-row align-items-center">
                <div class="col-lg-12">
                    <div class="about-title-box">
                        <div class="section-title">
                            <h3 class="wow fadeInUp">Why InnerSpace</h3>
                            <h2 class="text-anime-style-2">A quiet place to pause, understand how you feel, and <span>decide on one gentle next step.</span></h2>
                        </div>
                        <div class="about-us-btn wow fadeInUp" data-wow-delay="0.4s">
                            <a href="{{ url('/auth') }}" class="btn-default">Begin a check-in</a>
                        </div>
                    </div>
                </div>
            </div>
            <div class="row">
                @foreach ($about as [$file, $title, $text, $box, $delay])
                    <div class="col-lg-4 col-md-6">
                        <div class="about-us-item {{ $box }} wow fadeInUp" @if ($delay) data-wow-delay="{{ $delay }}" @endif>
                            <div class="about-us-image"><figure class="image-anime"><img src="{{ $site->imageUrl($file) }}" alt="{{ $site->imageAlt($file) }}"></figure></div>
                            <div class="about-item-content">
                                <h3>{{ $title }}</h3>
                                <p>{{ $text }}</p>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- How it works --}}
    <div class="what-we-do bg-section" id="how">
        <div class="container">
            <div class="row">
                <div class="col-lg-6">
                    <div class="what-we-do-content">
                        <div class="section-title">
                            <h3 class="wow fadeInUp">How it works</h3>
                            <h2 class="text-anime-style-2">Not a blank chatbot. A guided <span>wellness journey.</span></h2>
                            <p class="wow fadeInUp" data-wow-delay="0.2s">Mood check-ins, private sessions, reflection prompts, action plans, and safe crisis boundaries are built into every step.</p>
                        </div>
                        <div class="what-we-do-btn wow fadeInUp" data-wow-delay="0.4s">
                            <a href="{{ url('/auth') }}" class="btn-default">Try first check-in</a>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="what-we-do-item-list">
                        @foreach ($steps as $i => [$title, $text])
                            <div class="what-we-do-item wow fadeInUp" @if ($i) data-wow-delay="{{ number_format($i * 0.2, 1) }}s" @endif>
                                <div class="icon-box"><img src="{{ $img('icon-what-we-do-'.($i + 1).'.svg') }}" alt=""></div>
                                <div class="what-do-item-content">
                                    <h3>{{ $i + 1 }}. {{ $title }}</h3>
                                    <p>{{ $text }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- What you can talk about --}}
    <div class="our-services bg-section dark-section">
        <div class="container">
            <div class="row section-row align-items-center">
                <div class="col-lg-12">
                    <div class="section-title section-title-center">
                        <h3 class="wow fadeInUp">What you can bring</h3>
                        <h2 class="text-anime-style-2">Everyday pressures, handled with <span>gentle reflection</span></h2>
                    </div>
                </div>
            </div>
            <div class="row service-list">
                @foreach (config('innerspace.categories') as $i => $c)
                    <div class="col-lg-4 col-md-6">
                        <div class="service-item {{ $i === 0 ? 'active' : '' }} wow fadeInUp" @if ($i % 3) data-wow-delay="{{ number_format(($i % 3) * 0.2, 1) }}s" @endif>
                            <div class="icon-box"><img src="{{ $img('icon-service-'.($i + 1).'.svg') }}" alt=""></div>
                            <div class="service-content">
                                <h3>{{ $c['title'] }}</h3>
                                <p>{{ $c['description'] }}</p>
                            </div>
                            <div class="service-btn"><a href="{{ route('topic', str_replace('_', '-', $c['key'])) }}" class="readmore-btn">explore this topic</a></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Safety first --}}
    <div class="why-choose-us">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6">
                    <div class="why-choose-content">
                        <div class="section-title">
                            <h3 class="wow fadeInUp">Safety first</h3>
                            <h2 class="text-anime-style-2">Clear boundaries that keep <span>you safe</span></h2>
                            <p class="wow fadeInUp" data-wow-delay="0.2s">InnerSpace Global is not therapy, diagnosis, medical advice, or emergency support. It is built to know its limits.</p>
                        </div>
                        <div class="why-choose-item-list">
                            <div class="why-choose-item wow fadeInUp" data-wow-delay="0.4s">
                                <div class="why-choose-item-header">
                                    <div class="icon-box"><img src="{{ $img('icon-why-choose-1.svg') }}" alt=""></div>
                                    <div class="why-choose-item-title"><h3>Crisis-aware by design</h3></div>
                                </div>
                                <div class="why-choose-item-content"><p>If crisis language appears, normal AI replies stop and a fixed safety message points you to 112 (India) and people nearby.</p></div>
                            </div>
                            <div class="why-choose-item wow fadeInUp" data-wow-delay="0.6s">
                                <div class="why-choose-item-header">
                                    <div class="icon-box"><img src="{{ $img('icon-why-choose-2.svg') }}" alt=""></div>
                                    <div class="why-choose-item-title"><h3>Privacy-minded</h3></div>
                                </div>
                                <div class="why-choose-item-content"><p>Voice notes are turned into text and the audio is not kept. Payments are verified on the server.</p></div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="why-choose-image">
                        <figure class="image-anime"><img src="{{ $site->imageUrl('why_choose_image') }}" alt="{{ $site->imageAlt('why_choose_image') }}"></figure>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Pricing --}}
    <div class="our-pricing bg-section dark-section" id="pricing">
        <div class="container">
            <div class="row section-row">
                <div class="col-lg-12">
                    <div class="section-title section-title-center">
                        <h3 class="wow fadeInUp">Session packs</h3>
                        <h2 class="text-anime-style-2">Simple one-time sessions, <span>no subscription needed</span></h2>
                    </div>
                </div>
            </div>
            <div class="row pricing-4">
                @foreach ($plans as $key => $plan)
                    @php
                        $popular = $key === \App\Support\Plans::popularKey();
                        $isVoice = $plan['voice_turn_limit'] > 0;
                        $summaryLine = $isVoice ? $plan['voice_turn_limit'].' voice-turn guided session' : $plan['message_limit'].'-message support session';
                        $lines = [$isVoice ? 'Voice support' : 'AI-powered support', 'Mood check-in', 'Session summary', 'Safety guardrails'];
                    @endphp
                    <div class="col-xl-3 col-md-6">
                        <div class="pricing-box {{ $popular ? 'highlighted-box' : '' }} wow fadeInUp" @if ($loop->index) data-wow-delay="{{ number_format($loop->index * 0.2, 1) }}s" @endif>
                            @if ($popular)<span class="badge-pop">Most popular</span>@endif
                            <div class="pricing-header"><h3>{{ $plan['name'] }}</h3></div>
                            <div class="pricing-content">
                                <h2>{{ $plan['price'] }} <span>One-time</span></h2>
                                <p>{{ $summaryLine }}</p>
                            </div>
                            <div class="pricing-btn"><a href="{{ url('/auth') }}" class="btn-default">Book now</a></div>
                            <div class="pricing-list">
                                <ul>@foreach ($lines as $line)<li>{{ $line }}</li>@endforeach</ul>
                            </div>
                        </div>
                    </div>
                @endforeach
                <div class="col-lg-12">
                    <div class="pricing-benefit-list wow fadeInUp" data-wow-delay="0.6s">
                        <ul>
                            <li><img src="{{ $img('icon-pricing-benefit-1.svg') }}" alt="">Pay only for the session you book</li>
                            <li><img src="{{ $img('icon-pricing-benefit-2.svg') }}" alt="">Secure payment with Razorpay</li>
                            <li><img src="{{ $img('icon-pricing-benefit-3.svg') }}" alt="">Summary and action plan included</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- FAQ --}}
    <div class="our-faqs bg-section">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6">
                    <div class="faqs-content">
                        <div class="section-title">
                            <h3 class="wow fadeInUp">Frequently asked questions</h3>
                            <h2 class="text-anime-style-2">Helpful answers <span>before you begin</span></h2>
                        </div>
                        <div class="faq-accordion" id="faqaccordion">
                            @foreach ($faqs as $i => [$q, $a])
                                <div class="accordion-item wow fadeInUp" @if ($i) data-wow-delay="{{ number_format($i * 0.2, 1) }}s" @endif>
                                    <h2 class="accordion-header" id="heading{{ $i }}">
                                        <button class="accordion-button {{ $i === 0 ? '' : 'collapsed' }}" type="button" data-bs-toggle="collapse" data-bs-target="#collapse{{ $i }}" aria-expanded="{{ $i === 0 ? 'true' : 'false' }}" aria-controls="collapse{{ $i }}">
                                            Q{{ $i + 1 }}. {{ $q }}
                                        </button>
                                    </h2>
                                    <div id="collapse{{ $i }}" class="accordion-collapse collapse {{ $i === 0 ? 'show' : '' }}" aria-labelledby="heading{{ $i }}" data-bs-parent="#faqaccordion">
                                        <div class="accordion-body"><p>{!! $a !!}</p></div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="faqs-image-box">
                        <div class="faq-image"><figure class="image-anime reveal"><img src="{{ $site->imageUrl('faq_image') }}" alt="{{ $site->imageAlt('faq_image') }}"></figure></div>
                        <div class="faqs-cta-box">
                            <div class="icon-box"><img src="{{ $img('icon-faqs-cta.svg') }}" alt=""></div>
                            <div class="faqs-cta-box-content"><h3>Take it one small step at a time</h3></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-layout>
