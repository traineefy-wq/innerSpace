<x-legal-page title="Help lines" accent="in India" description="Emergency and mental health help lines in India, including 112, Tele-MANAS 14416 and KIRAN 1800-599-0019.">
    <div class="safety-hero">
        <x-icon name="phone-call" />
        <h1>If you need a person right now.</h1>
        <p>InnerSpace Global is an AI companion and cannot respond to emergencies. If you are in immediate danger, call <a href="tel:112" style="color: #e8c98f; font-weight: 700;">112</a> or go to the nearest hospital, and tell someone you trust.</p>
    </div>

    @foreach ($lines as $line)
        <div class="helpline {{ $line['emergency'] ? 'emergency' : '' }}">
            <div>
                <h3>{{ $line['name'] }}</h3>
                <p>{{ $line['for'] }}</p>
                <p class="meta">{{ $line['hours'] }}</p>
            </div>
            <a class="num" href="tel:{{ $line['tel'] }}" aria-label="Call {{ $line['name'] }} on {{ $line['number'] }}">{{ $line['number'] }}</a>
        </div>
    @endforeach

    <div class="in-note warn mt-4">Numbers and opening hours can change. If a line does not connect, please check the official website of the service or call 112. Help lines are run by other organisations, not by InnerSpace Global.</div>
    <div class="in-note">If you are worried about someone else, stay with them if it is safe to do so and help them reach one of these lines or a trusted person nearby.</div>
    <x-link-button href="{{ url('/safety') }}" variant="outline">Read our safety information</x-link-button>
</x-legal-page>
