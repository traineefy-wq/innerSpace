<footer class="main-footer bg-section dark-section">
    <div class="container">
        <div class="row">
            <div class="col-lg-6">
                <div class="about-footer">
                    <div class="footer-logo"><x-brand-mark /></div>
                    <div class="about-footer-content">
                        <p>InnerSpace Global is a private AI companion for reflection, journaling and stress support. Take it one small step at a time.</p>
                    </div>
                    <div class="footer-contact-details">
                        <div class="footer-contact-item">
                            <div class="icon-box"><img src="{{ asset('template/images/icon-phone.svg') }}" alt=""></div>
                            <div class="footer-contact-item-content">
                                <h3>In an emergency (India)</h3>
                                <p><a href="tel:112">Call 112</a> · <a href="{{ url('/helplines') }}">More help lines</a></p>
                            </div>
                        </div>
                        <div class="footer-contact-item">
                            <div class="icon-box"><img src="{{ asset('template/images/icon-mail.svg') }}" alt=""></div>
                            <div class="footer-contact-item-content">
                                <h3>Need help with the app?</h3>
                                <p><a href="{{ url('/help') }}">Help &amp; Support</a></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="footer-newsletter-box">
                    <div class="footer-safe">
                        <h3>Not for emergencies</h3>
                        <p>{{ config('innerspace.disclaimer') }}</p>
                        <a href="{{ url('/safety') }}" class="btn-default btn-highlighted">Read safety information</a>
                    </div>
                </div>
            </div>

            <div class="col-lg-12">
                <div class="footer-copyright">
                    <div class="footer-links">
                        <ul>
                            <li><a href="{{ url('/helplines') }}">Help lines</a></li>
                            <li><a href="{{ url('/topics') }}">Topics</a></li>
                            <li><a href="{{ url('/exercises') }}">Exercises</a></li>
                            <li><a href="{{ url('/safety') }}">Safety</a></li>
                            <li><a href="{{ url('/privacy') }}">Privacy</a></li>
                            <li><a href="{{ url('/terms') }}">Terms</a></li>
                            <li><a href="{{ url('/refund') }}">Refund</a></li>
                            <li><a href="{{ url('/disclaimer') }}">Disclaimer</a></li>
                            <li><a href="{{ url('/help') }}">Help</a></li>
                        </ul>
                    </div>
                    <div class="footer-copyright-text">
                        <p>© {{ date('Y') }} InnerSpace Global. All rights reserved.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</footer>
