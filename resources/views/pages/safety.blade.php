<x-legal-page title="Safety" accent="information">
    <div class="safety-hero">
        <x-icon name="alert-triangle" />
        <h1>Safety and emergency boundaries.</h1>
        <p>InnerSpace Global is not emergency support, therapy, diagnosis, or medical care.</p>
    </div>
    <div class="row">
        <div class="col-md-4"><x-card class="h-100"><x-icon name="phone-call" class="in-icon-lg" style="color: #b3423b;" /><h3 class="mt-3 mb-2">Immediate danger</h3><p>If you are in immediate danger or may harm yourself or someone else, contact emergency services now. In India, call 112.</p></x-card></div>
        <div class="col-md-4"><x-card class="h-100"><x-icon name="shield-check" class="in-icon-lg" /><h3 class="mt-3 mb-2">What the app does</h3><p>It supports reflection, journaling, grounding, stress support, and action planning.</p></x-card></div>
        <div class="col-md-4"><x-card class="h-100"><x-icon name="heart-handshake" class="in-icon-lg" /><h3 class="mt-3 mb-2">When to seek help</h3><p>For serious, recurring, unsafe, traumatic, or medical concerns, contact a qualified professional.</p></x-card></div>
    </div>
    <div class="in-note warn" style="padding: 22px 26px; font-size: 15px; line-height: 1.8;">{{ config('innerspace.disclaimer') }}</div>
    <x-card class="in-prose">
        <h2 class="mb-3">Safety-first boundaries</h2>
        <p>InnerSpace Global is a non-clinical AI wellness companion for guided reflection, journaling, emotional clarity, stress support, and self-awareness.</p>
        <p>It is not therapy, medical advice, diagnosis, treatment, cure, medication guidance, or emergency support. AI can be inaccurate or incomplete.</p>
        <p>Use is voluntary. For serious, recurring, traumatic, unsafe, medical, or crisis concerns, consult a qualified professional.</p>
        <p>Designed with Indian user-safety expectations in mind, including consent, crisis escalation guidance, privacy-first data handling, and clear non-clinical positioning. This is not legal advice.</p>
        <p>This document is product-level information and not legal advice. The product should be reviewed by a qualified legal professional before public launch.</p>
    </x-card>
    <div class="in-note"><x-icon name="phone-call" /> Looking for a person to talk to? See our list of <a href="{{ url('/helplines') }}">help lines in India</a>.</div>
    <x-link-button href="{{ url('/auth') }}">I understand, continue</x-link-button>
</x-legal-page>
