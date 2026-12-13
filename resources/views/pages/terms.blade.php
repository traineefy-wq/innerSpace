@php
$priceList = collect($plans)->map(fn ($p) => $p['name'].' Rs. '.number_format($p['price_paise'] / 100))->values();
$prices = $priceList->count() > 1 ? $priceList->slice(0, -1)->implode(', ').', and '.$priceList->last() : $priceList->first();
@endphp
<x-legal-page title="Terms">
    <x-card class="in-prose">
        <p>By using InnerSpace Global, you agree to use the product for voluntary self-reflection, journaling, stress support, and emotional clarity.</p>
        <p>The service is non-clinical. It is not therapy, medical advice, diagnosis, treatment, cure, medication guidance, or emergency support.</p>
        <p>You are responsible for deciding whether the product is suitable for you. For serious, recurring, traumatic, unsafe, medical, or crisis concerns, consult a qualified professional.</p>
        <p>If you are in immediate danger or may harm yourself or someone else, contact emergency services immediately. In India, call 112 and reach out to a trusted person nearby.</p>
        <p>AI can be inaccurate, unavailable, delayed, or incomplete. We may apply safety monitoring and crisis escalation guidance when risk signals appear.</p>
        <p>Payments unlock the selected one-time session limits shown at checkout. Existing prices are {{ $prices }}.</p>
        <p>This document is product-level information and not legal advice. The product should be reviewed by a qualified legal professional before public launch.</p>
    </x-card>
</x-legal-page>
