@php $reset = filled($token); @endphp
<x-focus-layout title="Update password" heading="Update password">
    <div class="in-card in-form" style="padding: 44px; max-width: 620px; margin: 0 auto;">
        <h2 class="in-title">Update password</h2>
        <p class="in-sub">Enter a new password for your InnerSpace Global account.</p>
        <form method="POST" action="{{ route('password.update') }}" class="mt-4" novalidate>
            @csrf
            @if ($reset)
                <input type="hidden" name="token" value="{{ $token }}">
                <input type="hidden" name="email" value="{{ $email }}">
            @else
                <div class="mb-3">
                    <label class="lbl" for="current_password"><x-icon name="lock" /> Current password</label>
                    <x-input id="current_password" type="password" name="current_password" autocomplete="current-password" required />
                </div>
            @endif
            <div class="mb-3">
                <label class="lbl" for="password"><x-icon name="lock" /> New password</label>
                <x-input id="password" type="password" name="password" autocomplete="new-password" required />
            </div>
            <div class="mb-4">
                <label class="lbl" for="password_confirmation"><x-icon name="lock" /> Confirm password</label>
                <x-input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" required />
            </div>
            <x-button type="submit" block>Update Password</x-button>
            @if ($errors->any())
                <p class="in-alert err" role="alert">{{ $errors->first() }}</p>
            @endif
        </form>
    </div>
</x-focus-layout>
