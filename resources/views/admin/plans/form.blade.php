@php
$editing = $plan->exists;
$kind = old('kind', $plan->voice_turn_limit > 0 ? 'voice' : 'text');
$limit = old('limit', $plan->voice_turn_limit > 0 ? $plan->voice_turn_limit : $plan->message_limit);
$price = old('price_rupees', $plan->price_paise ? rtrim(rtrim(number_format($plan->price_paise / 100, 2, '.', ''), '0'), '.') : '');
@endphp
<x-admin-layout :title="$editing ? 'Edit plan' : 'New plan'" active="/admin/plans">
    <form method="POST" action="{{ $editing ? url("/admin/plans/{$plan->id}") : url('/admin/plans') }}" class="adm-card">
        @csrf
        @if ($editing) @method('PUT') @endif
        <div class="adm-field">
            <label for="key">Plan key</label>
            @if ($editing)
                <input id="key" type="text" value="{{ $plan->key }}" disabled>
                <small>The key is permanent because past sessions refer to it.</small>
            @else
                <input id="key" type="text" name="key" value="{{ old('key') }}" placeholder="text_plus" required maxlength="40">
                <small>Lowercase letters, numbers and underscores. Cannot be changed later.</small>
            @endif
        </div>
        <div class="adm-field"><label for="name">Name shown to people</label><input id="name" type="text" name="name" value="{{ old('name', $plan->name) }}" maxlength="60" required></div>
        <div class="adm-field"><label for="price_rupees">Price (₹)</label><input id="price_rupees" type="text" inputmode="decimal" name="price_rupees" value="{{ $price }}" required style="max-width:200px;"><small>Minimum ₹1. New purchases only.</small></div>
        <div class="adm-field">
            <label>Session type</label>
            <label style="display:inline-flex; gap:6px; font-weight:400; margin-right:18px;"><input type="radio" name="kind" value="text" @checked($kind === 'text')> Text (messages)</label>
            <label style="display:inline-flex; gap:6px; font-weight:400;"><input type="radio" name="kind" value="voice" @checked($kind === 'voice')> Voice (turns)</label>
        </div>
        <div class="adm-field"><label for="limit">Messages or voice turns included</label><input id="limit" type="text" inputmode="numeric" name="limit" value="{{ $limit }}" required style="max-width:200px;"></div>
        <div class="adm-field"><label for="sort_order">Display order</label><input id="sort_order" type="text" inputmode="numeric" name="sort_order" value="{{ old('sort_order', $plan->sort_order) }}" style="max-width:200px;"><small>Lower numbers show first.</small></div>
        <div class="adm-field">
            <input type="hidden" name="is_popular" value="0">
            <label style="display:inline-flex; gap:8px; font-weight:400;"><input type="checkbox" name="is_popular" value="1" @checked(old('is_popular', $plan->is_popular)) @disabled($editing && ! $plan->is_active)> Show the “Most popular” badge on this plan (only one plan can have it)</label>
        </div>
        <div class="d-flex gap-2 mt-4">
            <button type="submit" class="adm-btn">{{ $editing ? 'Save changes' : 'Create plan' }}</button>
            <a href="{{ url('/admin/plans') }}" class="adm-btn outline">Cancel</a>
        </div>
    </form>
</x-admin-layout>
