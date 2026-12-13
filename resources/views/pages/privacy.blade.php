<x-legal-page title="Privacy" accent="policy" description="What InnerSpace Global collects, which services process it, and the choices you have.">
    <x-card class="in-prose">
        <h3 class="mb-2">What we process</h3>
        <p>InnerSpace Global processes account data, mood check-ins, session messages, summaries, payment records, and safety flags to provide the service, maintain safety, and improve reliability.</p>
        <p>We do not sell wellness data for advertising.</p>

        <h3 class="mt-4 mb-2">Services that help us run it</h3>
        <ul>
            <li><b>OpenAI</b> receives the text of your session messages to write replies, and the text of a session to write your summary. If you use a voice session, it also receives your voice note to turn it into text.</li>
            <li><b>Razorpay</b> handles payments. We store the order and payment reference and the amount, not your card or UPI details.</li>
            <li><b>Our email provider</b> delivers account emails such as password resets and, only if you turn them on, check-in reminders.</li>
        </ul>
        <p>These services process data to do their job for us. Please avoid sharing information you do not want processed for the service. AI can be inaccurate.</p>

        <h3 class="mt-4 mb-2">Voice</h3>
        <p>Your voice note is sent to the AI provider to be turned into text, and the audio file is deleted from our server as soon as that finishes. Only the text is kept, as part of your session.</p>

        <h3 class="mt-4 mb-2">Memory</h3>
        <p>When “Remember my earlier sessions” is on in Settings, short AI-written summaries of your last few completed sessions are sent to the AI along with your new messages so it can follow up on what you talked about before. Your raw earlier messages are not reused. Sessions that were paused for safety are not included. You can turn this off at any time and it applies from your next message.</p>

        <h3 class="mt-4 mb-2">Safety monitoring</h3>
        <p>We check your messages on our server for signs of crisis. When one is found, normal AI replies stop, a fixed safety message is shown, and the message and a safety flag are saved so that authorised staff can review them for safety. Such messages are not sent to the AI.</p>

        <h3 class="mt-4 mb-2">Reminder emails</h3>
        <p>Check-in reminders are off unless you turn them on in Settings. They contain no details about your mood or sessions, and every email has a link to turn them off.</p>

        <h3 class="mt-4 mb-2">Kept on your device only</h3>
        <p>Your journal draft and anything you write in the free exercises stay in your browser on your device. We do not receive them.</p>

        <h3 class="mt-4 mb-2">Your choices</h3>
        <p>You can change the AI’s tone, memory and reminders in Settings. Users can request deletion of account and wellness data through support, subject to payment, fraud-prevention, safety, or legal retention needs.</p>

        <h3 class="mt-4 mb-2">Not therapy or emergency support</h3>
        <p>InnerSpace Global is non-clinical guided reflection, not therapy, medical advice, diagnosis, treatment, cure, medication guidance, or emergency support.</p>
        <p>If you are in immediate danger or may harm yourself or someone else, contact emergency services immediately. In India, call 112 and reach out to a trusted person nearby. See our <a href="{{ url('/helplines') }}">help lines</a>.</p>
        <p>This document is product-level information and not legal advice. The product should be reviewed by a qualified legal professional before public launch.</p>
    </x-card>
</x-legal-page>
