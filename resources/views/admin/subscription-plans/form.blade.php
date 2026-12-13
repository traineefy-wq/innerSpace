@php
$editing = $plan->exists;
$price = old('price_rupees', $plan->price_paise ? rtrim(rtrim(number_format($plan->price_paise / 100, 2, '.', ''), '0'), '.') : '');
$features = old('features', implode("\n", $plan->features ?? []));
@endphp
<x-admin-layout :title="$editing ? 'Edit subscription plan' : 'New subscription plan'" active="/admin/subscription-plans">
    <form method="POST" action="{{ $editing ? url("/admin/subscription-plans/{$plan->id}") : url('/admin/subscription-plans') }}" class="adm-card">
        @csrf
        @if ($editing) @method('PUT') @endif
        <div class="adm-field"><label for="name">Name shown to people</label><input id="name" type="text" name="name" value="{{ old('name', $plan->name) }}" maxlength="60" required></div>
        <div class="adm-field"><label for="price_rupees">Price per month (₹)</label><input id="price_rupees" type="text" inputmode="decimal" name="price_rupees" value="{{ $price }}" required style="max-width:200px;"></div>
        <div class="adm-field"><label for="features">Features (one per line, 1–8 lines)</label><textarea id="features" name="features" rows="6" required>{{ $features }}</textarea><small>Each line up to 100 characters. Shown as plain text.</small></div>
        <div class="adm-field"><label for="sort_order">Display order</label><input id="sort_order" type="text" inputmode="numeric" name="sort_order" value="{{ old('sort_order', $plan->sort_order) }}" style="max-width:200px;"></div>
        <div class="adm-field">
            <input type="hidden" name="is_active" value="0">
            <label style="display:inline-flex; gap:8px; font-weight:400;"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $plan->is_active))> Show on the pricing page</label>
        </div>
        <div class="adm-field">
            <input type="hidden" name="is_recommended" value="0">
            <label style="display:inline-flex; gap:8px; font-weight:400;"><input type="checkbox" name="is_recommended" value="1" @checked(old('is_recommended', $plan->is_recommended))> Show the “Recommended” badge (only one plan can have it)</label>
        </div>
        <div class="d-flex gap-2 mt-4">
            <button type="submit" class="adm-btn">{{ $editing ? 'Save changes' : 'Create plan' }}</button>
            <a href="{{ url('/admin/subscription-plans') }}" class="adm-btn outline">Cancel</a>
        </div>
    </form>
</x-admin-layout>
